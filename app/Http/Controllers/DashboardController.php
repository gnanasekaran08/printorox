<?php

namespace App\Http\Controllers;

use App\Models\PrintJob;
use App\Models\Shop;
use Exception;
use Illuminate\Http\Request;

class DashboardController extends Controller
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

            $overallShopsCount = Shop::when($user && $user->type === 'shop', function ($query) use ($user) {
                return $query->where('user_id', $user->id);
            })->count();

            $todayPrintsCount = (clone $baseQuery)->whereDate('created_at', today())->count();

            $stats = [
                'total_jobs' => (clone $baseQuery)->count(),
                'today_jobs' => $todayPrintsCount,
                'total_revenue' => (float) ((clone $baseQuery)->sum('total_cost') ?? 0),
                'ready_to_print' => (clone $baseQuery)->where('status', 'paid')->count(),
                'verified_jobs' => (clone $baseQuery)->where('status', 'verified')->count(),
                'completed_jobs' => (clone $baseQuery)->where('status', 'completed')->count(),
                'overall_shops_count' => $overallShopsCount,
            ];

            $recentJobs = (clone $baseQuery)
                ->with('shop', 'attachments')
                ->orderBy('created_at', 'desc')
                ->limit(6)
                ->get();

            return inertia('Dashboard', [
                'stats' => $stats,
                'recent_jobs' => $recentJobs->toArray(),
                'data' => [
                    'overall_shops_count' => $overallShopsCount,
                    'today_prints_count' => $todayPrintsCount,
                    'stats' => $stats,
                ],
            ]);
        } catch (Exception $e) {
            return redirect()->back()->with('error', 'An error occurred while loading the dashboard. Please try again later. ERROR : '.$e->getMessage());
        }
    }

    /**
     * API stats endpoint for desktop app and metrics displays.
     */
    public function apiStats(Request $request)
    {
        try {
            $baseQuery = PrintJob::query()->whereNull('removed_at');

            $todayPrintsCount = (clone $baseQuery)->whereDate('created_at', today())->count();
            $todayCompleted = (clone $baseQuery)->whereDate('created_at', today())->where('status', 'completed')->count();
            $todayPending = (clone $baseQuery)->whereDate('created_at', today())->whereIn('status', ['paid', 'pending', 'verified'])->count();
            $totalJobs = (clone $baseQuery)->count();
            $completedJobs = (clone $baseQuery)->where('status', 'completed')->count();
            $totalPages = (clone $baseQuery)->sum('total_pages') ?? 0;
            $todayPages = (clone $baseQuery)->whereDate('created_at', today())->sum('total_pages') ?? 0;
            $totalRevenue = (float) ((clone $baseQuery)->sum('total_cost') ?? 0);
            $todayRevenue = (float) ((clone $baseQuery)->whereDate('created_at', today())->sum('total_cost') ?? 0);
            $shopsCount = Shop::count();

            return response()->json([
                'status' => 'success',
                'data' => [
                    'today_total' => $todayPrintsCount,
                    'today_completed' => $todayCompleted,
                    'today_pending' => $todayPending,
                    'today_pages' => (int) $todayPages,
                    'estimated_earnings' => '₹' . number_format($todayRevenue, 2),
                    'success_rate' => $todayPrintsCount > 0 ? round(($todayCompleted / $todayPrintsCount) * 100) . '%' : '100%',
                    'overall' => [
                        'total_print_jobs' => $totalJobs,
                        'total_shops' => $shopsCount,
                        'total_pages_printed' => (int) $totalPages,
                        'total_revenue' => '₹' . number_format($totalRevenue, 2),
                        'system_status' => 'Healthy & Online',
                        'printer_success_rate' => $totalJobs > 0 ? round(($completedJobs / $totalJobs) * 100, 1) . '%' : '100%',
                    ],
                ],
            ]);
        } catch (Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to fetch stats: ' . $e->getMessage(),
            ], 500);
        }
    }
}
