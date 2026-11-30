<script lang="ts">
    import { page } from '@inertiajs/svelte';
    import {
        Printer,
        Clock,
        CheckCircle2,
        PrinterCheck,
        IndianRupee,
        FileText,
        Store,
        ChevronRight,
        ArrowUpRight,
        Building2,
    } from 'lucide-svelte';
    import AppHead from '@/components/AppHead.svelte';
    import AppLayout from '@/layouts/AppLayout.svelte';
    import { dashboard } from '@/routes';
    import type { BreadcrumbItem } from '@/types';

    let {
        stats = {
            total_jobs: 0,
            today_jobs: 0,
            total_revenue: 0,
            ready_to_print: 0,
            verified_jobs: 0,
            completed_jobs: 0,
            overall_shops_count: 0,
        },
        recent_jobs = [],
        data = null,
    } = $props();

    const currentStats = $derived(stats || data?.stats || {});

    const breadcrumbs: BreadcrumbItem[] = [
        {
            title: 'Dashboard',
            href: dashboard().url,
        },
    ];

    function formatDateTime(dateStr: string): string {
        if (!dateStr) return '—';
        try {
            const date = new Date(dateStr);
            return new Intl.DateTimeFormat('en-IN', {
                month: 'short',
                day: 'numeric',
                hour: '2-digit',
                minute: '2-digit',
                hour12: true,
            }).format(date);
        } catch {
            return dateStr;
        }
    }

    function getStatusBadge(status: string) {
        switch (status?.toLowerCase()) {
            case 'paid':
                return {
                    label: 'Ready to Print',
                    classes: 'bg-emerald-100 text-emerald-800 border-emerald-200',
                    dot: 'bg-emerald-500',
                };
            case 'verified':
                return {
                    label: 'Verified',
                    classes: 'bg-blue-100 text-blue-800 border-blue-200',
                    dot: 'bg-blue-500',
                };
            case 'completed':
                return {
                    label: 'Completed',
                    classes: 'bg-slate-100 text-slate-700 border-slate-200',
                    dot: 'bg-slate-500',
                };
            case 'pending':
                return {
                    label: 'Pending',
                    classes: 'bg-amber-100 text-amber-800 border-amber-200',
                    dot: 'bg-amber-500',
                };
            default:
                return {
                    label: status || 'Unknown',
                    classes: 'bg-slate-100 text-slate-700 border-slate-200',
                    dot: 'bg-slate-400',
                };
        }
    }
</script>

<AppHead title="Dashboard" />

<AppLayout {breadcrumbs}>
    <div class="flex-1 space-y-6 p-4 sm:p-6 lg:p-8">
        <!-- Top Welcome Header -->
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-slate-900">
                    Dashboard Overview
                </h1>
                <p class="mt-1 text-sm text-slate-500">
                    Real-time metrics, printing statistics, and quick management links.
                </p>
            </div>
            <div class="flex items-center gap-2">
                <a
                    href="/print-jobs"
                    class="btn btn-sm btn-primary gap-1.5 shadow-xs"
                >
                    <Printer class="h-3.5 w-3.5" />
                    <span>View Print Jobs</span>
                </a>
                <a
                    href="/shops"
                    class="btn btn-sm btn-outline gap-1.5 border-slate-300 text-slate-700 hover:bg-slate-50"
                >
                    <Store class="h-3.5 w-3.5" />
                    <span>Manage Shops</span>
                </a>
            </div>
        </div>

        <!-- 5 KPI Insight Cards (Exact layout from Print Jobs) -->
        <div class="grid grid-cols-2 gap-3 sm:grid-cols-2 lg:grid-cols-5">
            <!-- 1. Total Jobs -->
            <div class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-xs transition hover:shadow-sm">
                <div class="flex items-center justify-between">
                    <span class="text-sm font-medium text-slate-500">Total Jobs</span>
                    <div class="flex h-9 w-9 items-center justify-center rounded-2xl bg-violet-100 text-violet-600">
                        <FileText class="h-4.5 w-4.5" />
                    </div>
                </div>
                <div class="mt-3 flex items-baseline gap-2">
                    <span class="text-3xl font-bold tracking-tight text-slate-900">
                        {currentStats?.total_jobs ?? 0}
                    </span>
                </div>
                <p class="mt-1.5 text-xs text-slate-400">All recorded jobs</p>
            </div>

            <!-- 2. Today's Jobs -->
            <div class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-xs transition hover:shadow-sm">
                <div class="flex items-center justify-between">
                    <span class="text-sm font-medium text-slate-500">Today's Jobs</span>
                    <div class="flex h-9 w-9 items-center justify-center rounded-2xl bg-blue-100 text-blue-600">
                        <Clock class="h-4.5 w-4.5" />
                    </div>
                </div>
                <div class="mt-3 flex items-baseline gap-2">
                    <span class="text-3xl font-bold tracking-tight text-slate-900">
                        {currentStats?.today_jobs ?? 0}
                    </span>
                    <span class="rounded-full bg-blue-50 px-2 py-0.5 text-xs font-semibold text-blue-600">
                        Today
                    </span>
                </div>
                <p class="mt-1.5 text-xs text-slate-400">Submitted today</p>
            </div>

            <!-- 3. Ready to Print -->
            <div class="rounded-2xl border border-emerald-300/80 bg-gradient-to-br from-white to-emerald-50/40 p-5 shadow-xs transition hover:shadow-sm">
                <div class="flex items-center justify-between">
                    <span class="text-sm font-medium text-emerald-700">Ready to Print</span>
                    <div class="flex h-9 w-9 items-center justify-center rounded-2xl bg-emerald-100 text-emerald-600">
                        <CheckCircle2 class="h-4.5 w-4.5" />
                    </div>
                </div>
                <div class="mt-3 flex items-baseline gap-2">
                    <span class="text-3xl font-bold tracking-tight text-emerald-950">
                        {currentStats?.ready_to_print ?? 0}
                    </span>
                    <span class="rounded-full bg-emerald-500 px-2.5 py-0.5 text-xs font-semibold text-white">
                        Action
                    </span>
                </div>
                <p class="mt-1.5 text-xs font-medium text-emerald-600/90">Paid & waiting for OTP</p>
            </div>

            <!-- 4. Verified -->
            <div class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-xs transition hover:shadow-sm">
                <div class="flex items-center justify-between">
                    <span class="text-sm font-medium text-slate-500">Verified</span>
                    <div class="flex h-9 w-9 items-center justify-center rounded-2xl bg-teal-100 text-teal-600">
                        <PrinterCheck class="h-4.5 w-4.5" />
                    </div>
                </div>
                <div class="mt-3 flex items-baseline gap-2">
                    <span class="text-3xl font-bold tracking-tight text-slate-900">
                        {currentStats?.verified_jobs ?? 0}
                    </span>
                </div>
                <p class="mt-1.5 text-xs text-slate-400">Code verified</p>
            </div>

            <!-- 5. Total Collection -->
            <div class="col-span-2 sm:col-span-2 lg:col-span-1 rounded-2xl border border-slate-200/80 bg-white p-5 shadow-xs transition hover:shadow-sm">
                <div class="flex items-center justify-between">
                    <span class="text-sm font-medium text-slate-500">Total Collection</span>
                    <div class="flex h-9 w-9 items-center justify-center rounded-2xl bg-amber-100 text-amber-600">
                        <IndianRupee class="h-4.5 w-4.5" />
                    </div>
                </div>
                <div class="mt-3 flex items-baseline gap-1">
                    <span class="text-3xl font-bold tracking-tight text-slate-900">
                        ₹{Number(currentStats?.total_revenue ?? 0).toLocaleString('en-IN', {
                            minimumFractionDigits: 2,
                            maximumFractionDigits: 2,
                        })}
                    </span>
                </div>
                <p class="mt-1.5 text-xs text-slate-400">Gross revenue</p>
            </div>
        </div>

        <!-- Recent Print Jobs Card -->
        <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-xs">
            <div class="flex items-center justify-between border-b border-slate-100 px-6 py-4">
                <div>
                    <h2 class="text-base font-bold text-slate-900">
                        Recent Print Jobs
                    </h2>
                    <p class="text-xs text-slate-500">
                        Latest incoming documents submitted for printing.
                    </p>
                </div>
                <a
                    href="/print-jobs"
                    class="group inline-flex items-center gap-1 text-xs font-semibold text-violet-600 hover:text-violet-700"
                >
                    <span>View all print jobs</span>
                    <ChevronRight class="h-3.5 w-3.5 transition group-hover:translate-x-0.5" />
                </a>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="border-b border-slate-200 bg-slate-50/75 text-xs font-semibold text-slate-600">
                        <tr>
                            <th class="py-3.5 pl-6 pr-3 font-medium">Doc No</th>
                            <th class="px-3 py-3.5 font-medium">Shop</th>
                            <th class="px-3 py-3.5 font-medium">Files & Settings</th>
                            <th class="px-3 py-3.5 font-medium text-center">Pages / Copies</th>
                            <th class="px-3 py-3.5 font-medium text-right">Amount</th>
                            <th class="px-3 py-3.5 font-medium text-center">Status</th>
                            <th class="py-3.5 pl-3 pr-6 text-right font-medium">Submitted</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-slate-700">
                        {#if !recent_jobs || recent_jobs.length === 0}
                            <tr>
                                <td colspan="7" class="py-10 text-center text-sm text-slate-500">
                                    No print jobs submitted yet.
                                </td>
                            </tr>
                        {/if}

                        {#each recent_jobs as job (job.id ?? job.job_uuid)}
                            {@const statusInfo = getStatusBadge(job.status)}
                            <tr class="transition hover:bg-slate-50/70">
                                <td class="py-3.5 pl-6 pr-3">
                                    <a
                                        href={`/print-jobs?search=${job.doc_no}`}
                                        class="inline-flex items-center gap-1 rounded-lg bg-slate-100 px-2.5 py-1 text-xs font-bold text-slate-800 transition hover:bg-violet-100 hover:text-violet-700"
                                    >
                                        <span>#{job.doc_no}</span>
                                        <ArrowUpRight class="h-3 w-3" />
                                    </a>
                                </td>

                                <td class="px-3 py-3.5">
                                    <div class="flex items-center gap-1.5">
                                        <Building2 class="h-3.5 w-3.5 text-slate-400 shrink-0" />
                                        <span class="max-w-[130px] truncate text-xs font-medium text-slate-800" title={job.shop?.name}>
                                            {job.shop?.name || 'Main Shop'}
                                        </span>
                                    </div>
                                </td>

                                <td class="px-3 py-3.5">
                                    <div class="flex flex-col gap-1 max-w-xs">
                                        {#each job.attachments || [] as attachment}
                                            <div class="flex flex-wrap items-center gap-1.5 text-xs">
                                                <span class="truncate max-w-[140px] font-medium text-slate-700" title={attachment.filename}>
                                                    {attachment.filename}
                                                </span>
                                                <span class="rounded bg-slate-100 px-1.5 py-0.2 text-[10px] font-medium text-slate-600">
                                                    {attachment.no_of_copies ?? 1}x
                                                </span>
                                                <span class="rounded px-1.5 py-0.2 text-[10px] font-semibold {attachment.is_color_print ? 'bg-orange-100 text-orange-700' : 'bg-slate-100 text-slate-600'}">
                                                    {attachment.is_color_print ? 'Color' : 'B&W'}
                                                </span>
                                            </div>
                                        {/each}
                                    </div>
                                </td>

                                <td class="px-3 py-3.5 text-center text-xs">
                                    <span class="font-semibold text-slate-800">{job.total_pages ?? 0} pgs</span>
                                    <span class="text-slate-400"> • </span>
                                    <span class="text-slate-500">{job.total_copies ?? 0} copies</span>
                                </td>

                                <td class="px-3 py-3.5 text-right font-bold text-slate-900">
                                    ₹{Number(job.total_cost ?? 0).toFixed(2)}
                                </td>

                                <td class="px-3 py-3.5 text-center">
                                    <span class="inline-flex items-center gap-1.5 rounded-full border px-2.5 py-0.5 text-[11px] font-semibold {statusInfo.classes}">
                                        <span class="h-1.5 w-1.5 rounded-full {statusInfo.dot}"></span>
                                        {statusInfo.label}
                                    </span>
                                </td>

                                <td class="py-3.5 pl-3 pr-6 text-right text-xs text-slate-500">
                                    {formatDateTime(job.created_at)}
                                </td>
                            </tr>
                        {/each}
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</AppLayout>
