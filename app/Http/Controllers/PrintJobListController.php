<?php

namespace App\Http\Controllers;

use App\Models\PrintJob;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class PrintJobListController extends Controller
{
    public function index(Request $request)
    {
        try {
            $user = auth()->user();

            $baseQuery = PrintJob::query()
                ->when($user && $user->type === 'shop', function ($query) use ($user) {
                    return $query->whereHas('shop', function ($q) use ($user) {
                        $q->where('user_id', $user->id);
                    });
                })
                ->whereNull('removed_at');

            // Quick summary metrics
            $stats = [
                'total_jobs' => (clone $baseQuery)->count(),
                'today_jobs' => (clone $baseQuery)->whereDate('created_at', today())->count(),
                'total_revenue' => (float) ((clone $baseQuery)->sum('total_cost') ?? 0),
                'ready_to_print' => (clone $baseQuery)->where('status', 'paid')->count(),
                'verified_jobs' => (clone $baseQuery)->where('status', 'verified')->count(),
                'completed_jobs' => (clone $baseQuery)->where('status', 'completed')->count(),
            ];

            $query = clone $baseQuery;

            // Search filter by doc_no, shop name, or attachment filename
            if ($request->filled('search')) {
                $search = trim((string) $request->input('search'));
                $query->where(function ($q) use ($search) {
                    $q->where('doc_no', 'like', "%{$search}%")
                        ->orWhereHas('shop', function ($sq) use ($search) {
                            $sq->where('name', 'like', "%{$search}%");
                        })
                        ->orWhereHas('attachments', function ($aq) use ($search) {
                            $aq->where('filename', 'like', "%{$search}%");
                        });
                });
            }

            // Status filter
            if ($request->filled('status') && $request->input('status') !== 'all') {
                $query->where('status', $request->input('status'));
            }

            $printJobs = $query
                ->with('shop', 'attachments')
                ->orderBy('created_at', 'desc')
                ->paginate(15)
                ->withQueryString();

            return inertia('PrintJobsList', [
                'print_jobs' => $printJobs->toArray(),
                'stats' => $stats,
                'filters' => [
                    'search' => (string) $request->input('search', ''),
                    'status' => (string) $request->input('status', 'all'),
                ],
            ]);
        } catch (Exception $e) {
            return redirect()->back()->withErrors(['error' => 'Failed to load print jobs. Please try again later. ERROR: '.$e->getMessage()]);
        }
    }

    /**
     * API endpoint to list print jobs for desktop counter apps and automated clients.
     */
    public function apiIndex(Request $request)
    {
        try {
            $baseQuery = PrintJob::query()->whereNull('removed_at');

            if ($request->filled('shop_uuid')) {
                $baseQuery->whereHas('shop', function ($q) use ($request) {
                    $q->where('uuid', $request->input('shop_uuid'));
                });
            } elseif ($request->filled('shop_id')) {
                $baseQuery->where('shop_id', $request->input('shop_id'));
            }

            if ($request->filled('search')) {
                $search = trim((string) $request->input('search'));
                $baseQuery->where(function ($q) use ($search) {
                    $q->where('doc_no', 'like', "%{$search}%")
                        ->orWhereHas('shop', function ($sq) use ($search) {
                            $sq->where('name', 'like', "%{$search}%");
                        })
                        ->orWhereHas('attachments', function ($aq) use ($search) {
                            $aq->where('filename', 'like', "%{$search}%");
                        });
                });
            }

            if ($request->filled('status') && $request->input('status') !== 'all') {
                $baseQuery->where('status', $request->input('status'));
            }

            $jobs = $baseQuery
                ->with('shop:id,name,uuid', 'attachments')
                ->orderBy('created_at', 'desc')
                ->limit(50)
                ->get()
                ->map(function ($job) {
                    return [
                        'id' => $job->id,
                        'job_uuid' => $job->job_uuid,
                        'printer_no' => (string) $job->doc_no,
                        'doc_no' => $job->doc_no,
                        'shop_name' => $job->shop?->name ?? 'Central Shop',
                        'submitted_at' => $job->submitted_at?->toIso8601String() ?? $job->created_at?->toIso8601String(),
                        'created_at' => $job->created_at?->toIso8601String(),
                        'status' => $job->status,
                        'code' => (string) $job->otp,
                        'total_pages' => $job->total_pages,
                        'total_copies' => $job->total_copies,
                        'total_cost' => (float) $job->total_cost,
                        'is_color' => (bool) $job->is_color,
                        'attachments' => $job->attachments->map(function ($att) {
                            return [
                                'id' => $att->id,
                                'name' => $att->filename,
                                'filename' => $att->filename,
                                'url' => asset('storage/'.$att->filepath),
                                'filepath' => asset('storage/'.$att->filepath),
                                'no_of_copies' => $att->no_of_copies ?? 1,
                                'is_color_print' => (bool) $att->is_color_print,
                                'printed_pages' => $att->printed_pages ?? 'all',
                                'specific_pages' => $att->specific_pages,
                                'total_pages' => $att->total_pages ?? 1,
                                'total_cost' => (float) ($att->total_cost ?? 0),
                            ];
                        })->values()->toArray(),
                    ];
                });

            return response()->json([
                'status' => 'success',
                'data' => $jobs,
            ]);
        } catch (Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to fetch print jobs: ' . $e->getMessage(),
            ], 500);
        }
    }

    public function removeFiles($uuid)
    {
        try {
            $printJob = PrintJob::where('job_uuid', $uuid)->first();

            if (! $printJob) {
                return response()->json(['status' => 'error', 'message' => 'No files found for this print job.'], 404);
            }

            if (Storage::disk('public')->exists('print-jobs/'.$printJob->job_uuid)) {
                Storage::disk('public')->deleteDirectory('print-jobs/'.$printJob->job_uuid);
            }

            $printJob->removed_at = now();
            $printJob->save();

            return response()->json(['status' => 'success', 'message' => 'Print job files removed successfully.'], 200);
        } catch (Exception $e) {
            return response()->json(['status' => 'error', 'message' => 'Failed to remove print job files. Please try again later. ERROR: '.$e->getMessage()], 500);
        }
    }
}
