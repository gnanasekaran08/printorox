<script lang="ts">
    import { page, router } from '@inertiajs/svelte';
    import {
        Printer,
        PrinterCheck,
        Trash2,
        Search,
        FileText,
        IndianRupee,
        Clock,
        CheckCircle2,
        Eye,
        RefreshCw,
        X,
        Building2,
        Copy,
        AlertCircle,
        FileStack,
        ChevronRight,
    } from 'lucide-svelte';
    import toast, { Toaster } from 'svelte-french-toast';
    import AppHead from '@/components/AppHead.svelte';
    import Pagination from '@/components/Pagination.svelte';
    import AppLayout from '@/layouts/AppLayout.svelte';
    import { dashboard } from '@/routes';
    import type { BreadcrumbItem } from '@/types';
    import ShowPrintOTPModal from './Modals/ShowPrintOTPModal.svelte';

    let {
        print_jobs,
        stats = {
            total_jobs: 0,
            today_jobs: 0,
            total_revenue: 0,
            ready_to_print: 0,
            verified_jobs: 0,
            completed_jobs: 0,
        },
        filters = {
            search: '',
            status: 'all',
        },
    } = $props();

    let canShowOTPModal = $state(false);
    let selectedPrintJobUuid = $state<string | null>(null);
    let selectedJobForDetails = $state<any | null>(null);
    let isDeleting = $state(false);

    let searchQuery = $state('');
    let activeStatus = $state('all');

    $effect(() => {
        searchQuery = filters?.search || '';
        activeStatus = filters?.status || 'all';
    });

    const breadcrumbs: BreadcrumbItem[] = [
        {
            title: 'Dashboard',
            href: dashboard().url,
        },
        {
            title: 'Print Jobs',
            href: '/print-jobs',
        },
    ];

    function applyFilter(newStatus?: string) {
        if (newStatus !== undefined) {
            activeStatus = newStatus;
        }

        router.get(
            '/print-jobs',
            {
                search: searchQuery.trim(),
                status: activeStatus,
            },
            {
                preserveState: true,
                replace: true,
            },
        );
    }

    function clearSearch() {
        searchQuery = '';
        applyFilter();
    }

    function refreshData() {
        router.reload();
    }

    const initatePrint = (uuid: string) => {
        selectedPrintJobUuid = uuid;
        canShowOTPModal = true;
    };

    const destroyPrintJob = async (uuid: string, docNo: number | string) => {
        if (
            !confirm(
                `Are you sure you want to remove print job #${docNo} and permanently delete its files?`,
            )
        ) {
            return;
        }

        isDeleting = true;
        try {
            const response = await fetch(`/print-jobs/${uuid}/delete-files`, {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': $page.props.csrf_token,
                    'Content-Type': 'application/json',
                    Accept: 'application/json',
                },
            });

            const data = await response.json();

            if (response.ok && data.status === 'success') {
                toast.success(data.message || 'Print job files deleted.');
                if (selectedJobForDetails?.job_uuid === uuid) {
                    selectedJobForDetails = null;
                }
                router.reload();
            } else {
                toast.error(data.message || 'Failed to remove print job files.');
            }
        } catch (error) {
            console.error('Error removing print job files:', error);
            toast.error('An error occurred while deleting the print job files.');
        } finally {
            isDeleting = false;
        }
    };

    function formatFileSize(bytes: number): string {
        if (!bytes) return '0 B';
        if (bytes < 1024) return bytes + ' B';
        if (bytes < 1024 * 1024) return (bytes / 1024).toFixed(1) + ' KB';
        return (bytes / (1024 * 1024)).toFixed(1) + ' MB';
    }

    function formatDateTime(dateStr: string): string {
        if (!dateStr) return '—';
        try {
            const date = new Date(dateStr);
            return new Intl.DateTimeFormat('en-IN', {
                month: 'short',
                day: 'numeric',
                year: 'numeric',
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
                    label: 'Payment Pending',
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

<Toaster />
<AppHead title="Print Jobs Summary" />

<AppLayout {breadcrumbs}>
    <div class="flex-1 space-y-6 p-4 sm:p-6 lg:p-8">
        <!-- Top Title & Action Header -->
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-slate-900">
                    Print Jobs Summary
                </h1>
                <p class="mt-1 text-sm text-slate-500">
                    Monitor incoming print jobs, verify customer OTP codes, and manage printed documents.
                </p>
            </div>
            <div class="flex items-center gap-2">
                <button
                    type="button"
                    onclick={refreshData}
                    class="btn btn-sm btn-outline gap-1.5 border-slate-300 text-slate-700 hover:bg-slate-50"
                    title="Refresh print jobs"
                >
                    <RefreshCw class="h-3.5 w-3.5" />
                    <span>Refresh</span>
                </button>
            </div>
        </div>

        <!-- Filter & Search Section -->
        <div class="flex flex-col gap-3 rounded-2xl border border-slate-200 bg-white p-3 shadow-xs md:flex-row md:items-center md:justify-between">
            <!-- Status Tabs -->
            <div class="flex flex-wrap items-center gap-1">
                {#each [
                    { id: 'all', label: 'All Jobs', count: stats?.total_jobs },
                    { id: 'paid', label: 'Ready to Print', count: stats?.ready_to_print },
                    { id: 'verified', label: 'Verified', count: stats?.verified_jobs },
                    { id: 'completed', label: 'Completed', count: stats?.completed_jobs },
                    { id: 'pending', label: 'Pending', count: null },
                ] as tab}
                    <button
                        type="button"
                        onclick={() => applyFilter(tab.id)}
                        class="flex items-center gap-1.5 rounded-xl px-3 py-1.5 text-xs font-medium transition {activeStatus === tab.id
                            ? 'bg-slate-900 text-white shadow-xs'
                            : 'bg-transparent text-slate-600 hover:bg-slate-100'}"
                    >
                        <span>{tab.label}</span>
                        {#if tab.count !== null && tab.count !== undefined}
                            <span
                                class="rounded-full px-1.5 py-0.2 text-[10px] {activeStatus === tab.id
                                    ? 'bg-white/20 text-white'
                                    : 'bg-slate-200 text-slate-700'}"
                            >
                                {tab.count}
                            </span>
                        {/if}
                    </button>
                {/each}
            </div>

            <!-- Search Bar -->
            <form
                onsubmit={(e) => {
                    e.preventDefault();
                    applyFilter();
                }}
                class="relative flex items-center md:w-72"
            >
                <Search class="absolute left-3 h-4 w-4 text-slate-400" />
                <input
                    type="text"
                    bind:value={searchQuery}
                    placeholder="Doc No, Shop, or File..."
                    class="h-9 w-full rounded-xl border border-slate-200 bg-slate-50 pl-9 pr-8 text-xs text-slate-800 placeholder-slate-400 focus:border-violet-500 focus:bg-white focus:outline-none"
                />
                {#if searchQuery}
                    <button
                        type="button"
                        onclick={clearSearch}
                        class="absolute right-2.5 text-slate-400 hover:text-slate-600"
                        title="Clear search"
                    >
                        <X class="h-3.5 w-3.5" />
                    </button>
                {/if}
            </form>
        </div>

        <!-- Print Jobs Table Card -->
        <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-xs">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="border-b border-slate-200 bg-slate-50/75 text-xs font-semibold text-slate-600">
                        <tr>
                            <th class="py-3.5 pl-4 pr-2 font-medium">Doc No</th>
                            <th class="px-3 py-3.5 font-medium">Shop</th>
                            <th class="px-3 py-3.5 font-medium">Uploaded Files & Settings</th>
                            <th class="px-3 py-3.5 font-medium text-center">Specs</th>
                            <th class="px-3 py-3.5 font-medium text-right">Total Cost</th>
                            <th class="px-3 py-3.5 font-medium text-center">Status</th>
                            <th class="px-3 py-3.5 font-medium">Submitted</th>
                            <th class="py-3.5 pl-3 pr-4 text-right font-medium">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-slate-700">
                        {#if !print_jobs?.data || print_jobs.data.length === 0}
                            <tr>
                                <td colspan="8" class="py-12 text-center">
                                    <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-2xl bg-slate-100 text-slate-400">
                                        <Printer class="h-6 w-6" />
                                    </div>
                                    <p class="mt-3 font-medium text-slate-800">No print jobs found</p>
                                    <p class="mt-1 text-xs text-slate-400">
                                        {#if searchQuery || activeStatus !== 'all'}
                                            Try adjusting your filters or search terms.
                                        {:else}
                                            New print requests submitted through the QR flow will show up here.
                                        {/if}
                                    </p>
                                </td>
                            </tr>
                        {/if}

                        {#each print_jobs?.data || [] as print_job (print_job.id ?? print_job.job_uuid)}
                            {@const statusInfo = getStatusBadge(print_job.status)}
                            <tr class="transition hover:bg-slate-50/70">
                                <!-- Doc No -->
                                <td class="py-3.5 pl-4 pr-2">
                                    <button
                                        type="button"
                                        onclick={() => (selectedJobForDetails = print_job)}
                                        class="group inline-flex items-center gap-1.5 rounded-lg bg-slate-100 px-2.5 py-1 text-xs font-bold text-slate-800 transition hover:bg-violet-100 hover:text-violet-700"
                                    >
                                        <span>#{print_job.doc_no}</span>
                                        <ChevronRight class="h-3 w-3 opacity-0 transition group-hover:opacity-100" />
                                    </button>
                                </td>

                                <!-- Shop Name -->
                                <td class="px-3 py-3.5">
                                    <div class="flex items-center gap-1.5">
                                        <Building2 class="h-3.5 w-3.5 text-slate-400 shrink-0" />
                                        <span class="max-w-[130px] truncate text-xs font-medium text-slate-800" title={print_job.shop?.name}>
                                            {print_job.shop?.name || 'Main Shop'}
                                        </span>
                                    </div>
                                </td>

                                <!-- Uploaded Files & Settings Breakdown -->
                                <td class="px-3 py-3.5">
                                    <div class="flex flex-col gap-1.5 max-w-sm">
                                        {#each print_job.attachments || [] as attachment, i}
                                            <div class="flex flex-wrap items-center gap-1.5 text-xs">
                                                <span
                                                    class="truncate max-w-[160px] font-medium text-slate-700"
                                                    title={attachment.filename}
                                                >
                                                    {attachment.filename}
                                                </span>
                                                <span class="rounded bg-slate-100 px-1.5 py-0.5 text-[11px] font-medium text-slate-600">
                                                    {attachment.no_of_copies ?? 1}x
                                                </span>
                                                <span class="rounded px-1.5 py-0.5 text-[11px] font-semibold {attachment.is_color_print ? 'bg-orange-100 text-orange-700' : 'bg-slate-100 text-slate-600'}">
                                                    {attachment.is_color_print ? 'Color' : 'B&W'}
                                                </span>
                                                <span class="rounded bg-violet-100 px-1.5 py-0.5 text-[11px] font-medium text-violet-700">
                                                    {attachment.printed_pages === 'specific'
                                                        ? `p. ${attachment.specific_pages || 'all'}`
                                                        : attachment.printed_pages === 'odd'
                                                          ? 'Odd'
                                                          : attachment.printed_pages === 'even'
                                                            ? 'Even'
                                                            : 'All'}
                                                </span>
                                            </div>
                                        {/each}
                                    </div>
                                </td>

                                <!-- Specs (Pages & Copies) -->
                                <td class="px-3 py-3.5 text-center">
                                    <div class="text-xs font-semibold text-slate-800">
                                        {print_job.total_pages ?? 0} pgs
                                    </div>
                                    <div class="text-[11px] text-slate-500">
                                        {print_job.total_copies ?? 0} copies
                                    </div>
                                </td>

                                <!-- Total Cost -->
                                <td class="px-3 py-3.5 text-right font-bold text-slate-900">
                                    ₹{Number(print_job.total_cost ?? 0).toFixed(2)}
                                </td>

                                <!-- Status Badge -->
                                <td class="px-3 py-3.5 text-center">
                                    <span
                                        class="inline-flex items-center gap-1.5 rounded-full border px-2.5 py-0.5 text-[11px] font-semibold {statusInfo.classes}"
                                    >
                                        <span class="h-1.5 w-1.5 rounded-full {statusInfo.dot}"></span>
                                        {statusInfo.label}
                                    </span>
                                </td>

                                <!-- Submitted At -->
                                <td class="px-3 py-3.5 text-xs text-slate-500">
                                    {formatDateTime(print_job.created_at)}
                                </td>

                                <!-- Actions -->
                                <td class="py-3.5 pl-3 pr-4 text-right">
                                    <div class="flex items-center justify-end gap-1.5">
                                        <!-- Verify OTP & Print -->
                                        <button
                                            type="button"
                                            onclick={() => initatePrint(print_job.job_uuid)}
                                            class="btn btn-xs gap-1 border-violet-200 bg-violet-50 text-violet-700 hover:bg-violet-600 hover:text-white"
                                            title="Verify collection code & print files"
                                        >
                                            <PrinterCheck class="h-3.5 w-3.5" />
                                            <span class="hidden sm:inline">Verify</span>
                                        </button>

                                        <!-- Details Button -->
                                        <button
                                            type="button"
                                            onclick={() => (selectedJobForDetails = print_job)}
                                            class="btn btn-square btn-ghost btn-xs text-slate-500 hover:bg-slate-100 hover:text-slate-800"
                                            title="View job details"
                                        >
                                            <Eye class="h-3.5 w-3.5" />
                                        </button>

                                        <!-- Delete Job -->
                                        <button
                                            type="button"
                                            disabled={isDeleting}
                                            onclick={() => destroyPrintJob(print_job.job_uuid, print_job.doc_no)}
                                            class="btn btn-square btn-ghost btn-xs text-slate-400 hover:bg-red-50 hover:text-red-600"
                                            title="Delete print job and files"
                                        >
                                            <Trash2 class="h-3.5 w-3.5" />
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        {/each}
                    </tbody>
                </table>
            </div>

            <!-- Pagination Bar -->
            {#if print_jobs?.last_page > 1}
                <div class="flex items-center justify-between border-t border-slate-200 bg-slate-50/50 px-4 py-3">
                    <p class="text-xs text-slate-500">
                        Showing <span class="font-semibold">{print_jobs?.from || 0}</span> to <span class="font-semibold">{print_jobs?.to || 0}</span> of <span class="font-semibold">{print_jobs?.total || 0}</span> jobs
                    </p>
                    <Pagination
                        links={print_jobs?.links || []}
                        total={print_jobs?.total || 0}
                    />
                </div>
            {/if}
        </div>
    </div>
</AppLayout>

<!-- Job Details Slide-Over / Modal -->
{#if selectedJobForDetails}
    {@const job = selectedJobForDetails}
    {@const jobStatus = getStatusBadge(job.status)}
    <div class="fixed inset-0 z-50 flex items-center justify-end bg-black/40 backdrop-blur-xs">
        <!-- Backdrop -->
        <button
            type="button"
            class="absolute inset-0 h-full w-full cursor-default"
            aria-label="Close modal"
            onclick={() => (selectedJobForDetails = null)}
        ></button>

        <!-- Panel -->
        <div class="relative z-10 flex h-full w-full max-w-lg flex-col bg-white shadow-2xl animate-slide-left">
            <!-- Header -->
            <div class="flex items-center justify-between border-b border-slate-100 px-6 py-4">
                <div>
                    <div class="flex items-center gap-2">
                        <h2 class="text-lg font-bold text-slate-900">
                            Document #{job.doc_no}
                        </h2>
                        <span class="rounded-full border px-2 py-0.5 text-xs font-semibold {jobStatus.classes}">
                            {jobStatus.label}
                        </span>
                    </div>
                    <p class="mt-0.5 text-xs text-slate-500">
                        Printing at {job.shop?.name || 'Main Shop'}
                    </p>
                </div>
                <button
                    type="button"
                    onclick={() => (selectedJobForDetails = null)}
                    class="btn btn-circle btn-ghost btn-sm text-slate-400 hover:text-slate-700"
                    aria-label="Close details"
                >
                    <X class="h-4 w-4" />
                </button>
            </div>

            <!-- Content Area -->
            <div class="flex-1 overflow-y-auto p-6 space-y-6">
                <!-- KPI Highlights -->
                <div class="grid grid-cols-3 gap-2 rounded-2xl bg-slate-50 p-3 text-center">
                    <div>
                        <span class="text-[11px] text-slate-500">Total Pages</span>
                        <p class="mt-0.5 text-lg font-bold text-slate-900">{job.total_pages ?? 0}</p>
                    </div>
                    <div class="border-x border-slate-200">
                        <span class="text-[11px] text-slate-500">Total Copies</span>
                        <p class="mt-0.5 text-lg font-bold text-slate-900">{job.total_copies ?? 0}</p>
                    </div>
                    <div>
                        <span class="text-[11px] text-slate-500">Total Amount</span>
                        <p class="mt-0.5 text-lg font-bold text-violet-700">₹{Number(job.total_cost ?? 0).toFixed(2)}</p>
                    </div>
                </div>

                <!-- OTP Information -->
                <div class="rounded-2xl border border-violet-100 bg-violet-50/50 p-4">
                    <div class="flex items-center justify-between">
                        <div>
                            <span class="text-xs font-semibold text-violet-900">Collection Code (OTP)</span>
                            <p class="text-xs text-slate-500">Provided to customer on confirmation</p>
                        </div>
                        <span class="font-mono text-xl font-bold tracking-widest text-violet-700">
                            {job.otp ?? '----'}
                        </span>
                    </div>
                    {#if job.otp_expires_at}
                        <p class="mt-2 text-[11px] text-violet-600/75">
                            Valid until {formatDateTime(job.otp_expires_at)}
                        </p>
                    {/if}
                </div>

                <!-- Itemized Documents List -->
                <div>
                    <h3 class="text-xs font-bold uppercase tracking-wider text-slate-400">
                        Uploaded Documents ({job.attachments?.length || 0})
                    </h3>
                    <div class="mt-3 space-y-3">
                        {#each job.attachments || [] as attachment, i}
                            <div class="rounded-xl border border-slate-200 p-3.5 space-y-2">
                                <div class="flex items-start justify-between gap-2">
                                    <div class="min-w-0">
                                        <p class="truncate text-xs font-semibold text-slate-800" title={attachment.filename}>
                                            {attachment.filename}
                                        </p>
                                        <p class="text-[11px] text-slate-400">
                                            {formatFileSize(attachment.filesize)} • {attachment.filetype}
                                        </p>
                                    </div>
                                    <span class="font-bold text-xs text-slate-900">
                                        ₹{Number(attachment.total_cost ?? 0).toFixed(2)}
                                    </span>
                                </div>

                                <div class="flex flex-wrap items-center gap-1.5 pt-1 text-xs">
                                    <span class="rounded bg-slate-100 px-2 py-0.5 font-medium text-slate-700">
                                        {attachment.no_of_copies ?? 1} {attachment.no_of_copies > 1 ? 'copies' : 'copy'}
                                    </span>
                                    <span class="rounded px-2 py-0.5 font-semibold {attachment.is_color_print ? 'bg-orange-100 text-orange-700' : 'bg-slate-100 text-slate-600'}">
                                        {attachment.is_color_print ? 'Color' : 'B&W'}
                                    </span>
                                    <span class="rounded bg-violet-100 px-2 py-0.5 font-medium text-violet-700">
                                        {attachment.printed_pages === 'specific'
                                            ? `Pages: ${attachment.specific_pages || 'all'}`
                                            : attachment.printed_pages === 'odd'
                                              ? 'Odd pages'
                                              : attachment.printed_pages === 'even'
                                                ? 'Even pages'
                                                : 'All pages'}
                                    </span>
                                    <span class="ml-auto text-xs text-slate-500">
                                        {attachment.total_pages ?? 1} pages
                                    </span>
                                </div>
                            </div>
                        {/each}
                    </div>
                </div>

                <!-- Meta Details -->
                <div class="rounded-xl bg-slate-50 p-3.5 text-xs text-slate-600 space-y-1.5">
                    <div class="flex justify-between">
                        <span class="text-slate-400">Submitted at</span>
                        <span>{formatDateTime(job.created_at)}</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-slate-400">Job UUID</span>
                        <span class="font-mono text-[11px] text-slate-500 truncate max-w-[200px]">{job.job_uuid}</span>
                    </div>
                </div>
            </div>

            <!-- Footer Action Buttons -->
            <div class="flex items-center gap-2 border-t border-slate-100 p-4">
                <button
                    type="button"
                    onclick={() => {
                        const uuid = job.job_uuid;
                        selectedJobForDetails = null;
                        initatePrint(uuid);
                    }}
                    class="btn btn-primary flex-1 gap-1.5"
                >
                    <PrinterCheck class="h-4 w-4" />
                    Verify Code & Print
                </button>
                <button
                    type="button"
                    onclick={() => destroyPrintJob(job.job_uuid, job.doc_no)}
                    class="btn btn-outline btn-error gap-1.5"
                    title="Delete files"
                >
                    <Trash2 class="h-4 w-4" />
                    Delete
                </button>
            </div>
        </div>
    </div>
{/if}

<!-- OTP Verification & Print Modal -->
{#if canShowOTPModal}
    <ShowPrintOTPModal
        printJobUuid={selectedPrintJobUuid}
        onClose={() => {
            canShowOTPModal = false;
            selectedPrintJobUuid = null;
        }}
        triggerToast={(message: string, type: 'success' | 'error' = 'success') => {
            if (type === 'success') {
                toast.success(message);
                router.reload();
            } else {
                toast.error(message);
            }
        }}
    />
{/if}

<style>
    @keyframes slide-left {
        from {
            transform: translateX(100%);
        }
        to {
            transform: translateX(0);
        }
    }

    .animate-slide-left {
        animation: slide-left 0.25s ease-out;
    }
</style>
