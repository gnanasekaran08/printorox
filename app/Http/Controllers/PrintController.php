<?php

namespace App\Http\Controllers;

use App\Models\Attachment;
use App\Models\PrintJob;
use App\Models\Shop;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Inertia\Inertia;

class PrintController extends Controller
{
    /**
     * Show the QR code scanner page.
     */
    public function scan()
    {
        return Inertia::render('ScanQR');
    }

    /**
     * Show the print upload page.
     */
    public function print(Request $request, ?string $shop_uuid = null)
    {
        try {
            $shop = null;
            if ($shop_uuid) {
                $shop = Shop::where('uuid', $shop_uuid)->first();

                if (! $shop) {
                    return redirect()->back()->withErrors(['shop' => 'Shop is not active.']);
                }
            }

            return Inertia::render('PrintUpload', [
                'shop' => $shop,
                'shopUuid' => $shop_uuid,
            ]);
        } catch (Exception $e) {
            Log::error('Error fetching shop', ['error' => $e->getMessage()]);
        }

    }

    /**
     * Upload files and create a print job.
     */
    public function upload(Request $request)
    {
        Log::info('Received print upload request', [
            'files' => $request->file('files') ? count($request->file('files')) : 0,
        ]);

        $request->validate([
            'files' => 'required|array|min:1',
            'files.*' => 'required|file|mimes:pdf,doc,docx,jpg,jpeg,png|max:10240',
            'shop_uuid' => 'nullable|string|exists:shops,uuid',
            'copies' => 'nullable|integer|min:1|max:100',
            'is_color' => 'nullable|boolean',
            'is_double_sided' => 'nullable|boolean',
            'settings' => 'nullable',
        ]);

        $rawSettings = $request->input('settings');
        if (is_string($rawSettings)) {
            $fileSettings = json_decode($rawSettings, true) ?? [];
        } elseif (is_array($rawSettings)) {
            $fileSettings = $rawSettings;
        } else {
            $fileSettings = [];
        }

        $shop = null;
        if ($request->shop_uuid) {
            $shop = Shop::where('uuid', $request->shop_uuid)->first();
        }

        if (! $shop) {
            $shop = Shop::where('id', 1)->first();
        }

        $pricePerPageBW = (float) ($shop?->normal_print_price ?? 5);
        $pricePerPageColor = (float) ($shop?->color_print_price ?? 15);

        // Create initial print job
        $printJob = PrintJob::create([
            'shop_id' => $shop?->id,
            'job_uuid' => Str::uuid(),
            'user_id' => 1,
            'doc_no' => rand(100000, 999999),
            'status' => 'pending',
            'total_copies' => 0,
            'is_color' => false,
            'is_double_sided' => (bool) $request->input('is_double_sided', false),
            'otp' => rand(1000, 9999),
            'otp_expires_at' => now()->addHours(24),
        ]);

        $totalJobPages = 0;
        $totalJobCopies = 0;
        $totalJobCost = 0;
        $hasAnyColor = false;

        // Store files and their individual settings
        foreach ($request->file('files') as $index => $file) {
            $filename = $file->getClientOriginalName();
            $filepath = $file->store('print-jobs/'.$printJob->job_uuid, 'public');

            $setting = $fileSettings[$index] ?? [];
            $noOfCopies = isset($setting['no_of_copies'])
                ? max(1, min(100, (int) $setting['no_of_copies']))
                : max(1, (int) ($request->input('copies') ?? 1));

            $isColorPrint = isset($setting['is_color_print'])
                ? filter_var($setting['is_color_print'], FILTER_VALIDATE_BOOLEAN)
                : (bool) $request->input('is_color', false);

            $printedPages = in_array($setting['printed_pages'] ?? '', ['all', 'specific', 'odd', 'even'])
                ? $setting['printed_pages']
                : 'all';

            $specificPages = ! empty($setting['specific_pages']) ? (string) $setting['specific_pages'] : null;

            $originalPages = $this->estimatePages($file);
            $calculatedPages = $this->calculatePrintedPages($originalPages, $printedPages, $specificPages);

            $pricePerPage = $isColorPrint ? $pricePerPageColor : $pricePerPageBW;
            $attachmentCost = round($calculatedPages * $noOfCopies * $pricePerPage, 2);

            if ($request->input('is_double_sided')) {
                $attachmentCost *= 0.9;
            }

            Attachment::create([
                'print_job_id' => $printJob->id,
                'filename' => $filename,
                'filepath' => $filepath,
                'filesize' => $file->getSize(),
                'filetype' => $file->getClientMimeType() ?: $file->getClientOriginalExtension(),
                'no_of_copies' => $noOfCopies,
                'is_color_print' => $isColorPrint,
                'printed_pages' => $printedPages,
                'specific_pages' => $specificPages,
                'total_pages' => $calculatedPages,
                'total_cost' => $attachmentCost,
            ]);

            $totalJobPages += ($calculatedPages * $noOfCopies);
            $totalJobCopies += $noOfCopies;
            $totalJobCost += $attachmentCost;

            if ($isColorPrint) {
                $hasAnyColor = true;
            }
        }

        $printJob->update([
            'total_pages' => $totalJobPages,
            'total_copies' => $totalJobCopies,
            'total_cost' => round($totalJobCost, 2),
            'is_color' => $hasAnyColor,
        ]);

        return response()->json([
            'success' => true,
            'print_job' => $printJob->fresh()->load('attachments'),
        ]);
    }

    /**
     * Process payment (mock implementation for GPay).
     */
    public function processPayment(Request $request)
    {
        $request->validate([
            'print_job_id' => 'required|exists:print_jobs,id',
            'payment_method' => 'required|in:gpay,card,cash',
        ]);

        try {
            $printJob = PrintJob::findOrFail($request->print_job_id);

            // In a real app, you'd integrate with actual payment gateway
            // For now, we'll mock the payment
            $printJob->update([
                'status' => 'paid',
                'submitted_at' => now(),
            ]);

            return response()->json([
                'status' => 'success',
                'message' => 'Payment successful!',
                'otp' => $printJob->otp,
                'print_job' => $printJob,
                'doc_no' => $printJob->doc_no,
            ], 200);

        } catch (Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Payment failed. Please try again. ERROR: '.$e->getMessage(),
            ], 500);
        }

    }

    /**
     * Estimate number of pages in a file.
     */
    private function estimatePages($file): int
    {
        $extension = strtolower($file->getClientOriginalExtension());

        // For images, count as 1 page
        if (in_array($extension, ['jpg', 'jpeg', 'png'])) {
            return 1;
        }

        // For PDFs, try to get page count (simplified)
        if ($extension === 'pdf') {
            // In a real app, you'd use a PDF library
            // For now, estimate based on file size
            $sizeInKb = $file->getSize() / 1024;

            return max(1, (int) ceil($sizeInKb / 100));
        }

        // For documents
        if (in_array($extension, ['doc', 'docx'])) {
            $sizeInKb = $file->getSize() / 1024;

            return max(1, (int) ceil($sizeInKb / 50));
        }

        return 1;
    }

    /**
     * Calculate printed pages count based on selection type.
     */
    private function calculatePrintedPages(int $originalPages, string $printedPagesType, ?string $specificPages = null): int
    {
        if ($originalPages <= 1) {
            return 1;
        }

        return match ($printedPagesType) {
            'odd' => (int) ceil($originalPages / 2),
            'even' => max(1, (int) floor($originalPages / 2)),
            'specific' => $this->parseSpecificPagesCount($specificPages, $originalPages),
            default => $originalPages,
        };
    }

    /**
     * Parse specific pages string (e.g. "1-3, 5, 8-10") and count valid pages within bounds.
     */
    private function parseSpecificPagesCount(?string $specificPages, int $originalPages): int
    {
        if (! $specificPages) {
            return $originalPages;
        }

        $selectedPages = [];
        $parts = explode(',', $specificPages);

        foreach ($parts as $part) {
            $part = trim($part);
            if (empty($part)) {
                continue;
            }

            if (str_contains($part, '-')) {
                $range = explode('-', $part);
                $start = (int) trim($range[0] ?? 0);
                $end = (int) trim($range[1] ?? 0);

                if ($start > 0 && $end >= $start) {
                    for ($p = $start; $p <= min($end, $originalPages); $p++) {
                        $selectedPages[$p] = true;
                    }
                }
            } else {
                $page = (int) $part;
                if ($page > 0 && $page <= $originalPages) {
                    $selectedPages[$page] = true;
                }
            }
        }

        return ! empty($selectedPages) ? count($selectedPages) : max(1, min(count($parts), $originalPages));
    }

    /**
     * Verify OTP for a print job.
     */
    public function verifyOtp(Request $request)
    {
        $request->validate([
            'print_job_uuid' => 'required_without:doc_no|nullable|string',
            'doc_no' => 'required_without:print_job_uuid|nullable|integer',
            'otp' => 'required|string|size:4',
        ]);

        $query = PrintJob::query();
        if ($request->filled('print_job_uuid')) {
            $query->where('job_uuid', $request->print_job_uuid);
        } elseif ($request->filled('doc_no')) {
            $query->where('doc_no', $request->doc_no);
        }

        $printJob = $query->first();

        if (! $printJob) {
            return response()->json([
                'status' => 'error',
                'message' => 'Print job not found.',
            ], 404);
        }

        if ($printJob->otp_expires_at && now()->gt($printJob->otp_expires_at)) {
            return response()->json([
                'status' => 'error',
                'message' => 'OTP has expired. Please create a new print job.',
            ], 400);
        }

        if ((int) $printJob->otp !== (int) $request->otp) {
            return response()->json([
                'status' => 'error',
                'message' => 'Invalid OTP. Please try again.',
            ], 400);
        }

        try {

            // Mark as verified/ready to print
            $printJob->update([
                'status' => 'verified',
            ]);

            $files = $printJob->attachments()
                ->get()
                ->map(function ($attachment) {
                    return [
                        'id' => $attachment->id,
                        'filename' => $attachment->filename,
                        'filepath' => asset('storage/'.$attachment->filepath),
                        'no_of_copies' => $attachment->no_of_copies,
                        'is_color_print' => $attachment->is_color_print,
                        'printed_pages' => $attachment->printed_pages,
                        'specific_pages' => $attachment->specific_pages,
                        'total_pages' => $attachment->total_pages,
                        'total_cost' => $attachment->total_cost,
                    ];
                });

            return response()->json([
                'status' => 'success',
                'message' => 'OTP verified successfully!',
                'data' => [
                    'print_job_uuid' => $printJob->job_uuid,
                    'doc_no' => $printJob->doc_no,
                    'status' => $printJob->status,
                    'shop_id' => $printJob->shop_id,
                    'total_copies' => $printJob->total_copies,
                    'total_pages' => $printJob->total_pages,
                    'total_cost' => $printJob->total_cost,
                    'is_color' => $printJob->is_color,
                    'is_double_sided' => $printJob->is_double_sided,
                    'files' => $files,
                ],
            ]);

        } catch (Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'An error occurred while verifying OTP. Please try again. ERROR: '.$e->getMessage(),
            ], 500);
        }

    }

    /**
     * Lookup a print job by document number or UUID (useful for desktop / status checks).
     */
    public function lookup(Request $request, $doc_no = null)
    {
        $targetDocNo = $doc_no ?? $request->input('doc_no');
        $targetUuid = $request->input('print_job_uuid') ?? $request->input('job_uuid');

        if (! $targetDocNo && ! $targetUuid) {
            return response()->json([
                'status' => 'error',
                'message' => 'Please provide a doc_no or print_job_uuid.',
            ], 422);
        }

        $query = PrintJob::query()->with('shop:id,name,uuid', 'attachments');

        if ($targetDocNo) {
            $query->where('doc_no', $targetDocNo);
        } else {
            $query->where('job_uuid', $targetUuid);
        }

        $printJob = $query->first();

        if (! $printJob) {
            return response()->json([
                'status' => 'error',
                'message' => 'Print job not found.',
            ], 404);
        }

        return response()->json([
            'status' => 'success',
            'data' => [
                'job_uuid' => $printJob->job_uuid,
                'doc_no' => $printJob->doc_no,
                'status' => $printJob->status,
                'shop' => $printJob->shop,
                'total_pages' => $printJob->total_pages,
                'total_copies' => $printJob->total_copies,
                'total_cost' => $printJob->total_cost,
                'is_color' => $printJob->is_color,
                'is_double_sided' => $printJob->is_double_sided,
                'attachments_count' => $printJob->attachments->count(),
                'created_at' => $printJob->created_at,
                'otp_expires_at' => $printJob->otp_expires_at,
            ],
        ]);
    }

    /**
     * Mark print job as completed (called by desktop printer agent after printing).
     */
    public function complete(Request $request)
    {
        $request->validate([
            'print_job_uuid' => 'required_without:doc_no|nullable|string',
            'doc_no' => 'required_without:print_job_uuid|nullable|integer',
        ]);

        $query = PrintJob::query();
        if ($request->filled('print_job_uuid')) {
            $query->where('job_uuid', $request->print_job_uuid);
        } else {
            $query->where('doc_no', $request->doc_no);
        }

        $printJob = $query->first();

        if (! $printJob) {
            return response()->json([
                'status' => 'error',
                'message' => 'Print job not found.',
            ], 404);
        }

        $printJob->update([
            'status' => 'completed',
            'completed_at' => now(),
        ]);

        return response()->json([
            'status' => 'success',
            'message' => 'Print job marked as completed successfully.',
            'data' => [
                'job_uuid' => $printJob->job_uuid,
                'doc_no' => $printJob->doc_no,
                'status' => $printJob->status,
                'completed_at' => $printJob->completed_at,
            ],
        ]);
    }

    public function deletePrintJobByDocNo(Request $request)
    {
        $docNo = $request->input('doc_no');
        $uuid = $request->input('print_job_uuid') ?? $request->input('job_uuid');

        if (! $docNo && ! $uuid) {
            return response()->json([
                'status' => 'error',
                'message' => 'Validation failed. Please provide a valid doc_no or print_job_uuid.',
            ], 400);
        }

        $query = PrintJob::query();
        if ($docNo) {
            $query->where('doc_no', $docNo);
        } else {
            $query->where('job_uuid', $uuid);
        }

        $printJob = $query->first();

        if (! $printJob) {
            return response()->json([
                'status' => 'error',
                'message' => 'Print job not found.',
            ], 404);
        }

        try {
            if (Storage::disk('public')->exists('print-jobs/'.$printJob->job_uuid)) {
                Storage::disk('public')->deleteDirectory('print-jobs/'.$printJob->job_uuid);
            }

            $printJob->removed_at = now();
            $printJob->save();

            return response()->json([
                'status' => 'success',
                'message' => 'Print job and associated files deleted successfully.',
            ]);

        } catch (Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'An error occurred while deleting the print job. Please try again. ERROR: '.$e->getMessage(),
            ], 500);
        }

    }
}
