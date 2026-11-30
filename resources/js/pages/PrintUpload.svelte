<script lang="ts">
    import { page, router } from '@inertiajs/svelte';
    import {
        Upload,
        FileText,
        Trash2,
        Plus,
        Minus,
        CheckCircle,
        Printer,
        Copy,
        Palette,
        ShoppingCart,
        CreditCard,
        Smartphone,
        ArrowLeft,
        Loader2,
        X,
        Check,
        ChevronRight,
        FileStack,
        IndianRupee,
        AlertTriangle,
        Settings,
        BookOpen,
    } from 'lucide-svelte';
    import { onMount } from 'svelte';
    import toast, { Toaster } from 'svelte-french-toast';
    import AppHead from '@/components/AppHead.svelte';
    import AppLogoIcon from '@/components/AppLogoIcon.svelte';

    export interface FileSetting {
        no_of_copies: number;
        is_color_print: boolean;
        printed_pages: 'all' | 'specific' | 'odd' | 'even';
        specific_pages: string;
    }

    let {
        shop = null,
        shopUuid = null,
    }: {
        shop: {
            id: number;
            name: string;
            uuid: string;
            normal_print_price: number;
            color_print_price: number;
            double_sided_print_price: number;
        } | null;
        shopUuid: string | null;
    } = $props();

    // State
    let currentStep = $state<'upload' | 'settings' | 'checkout' | 'success'>('upload');
    let files = $state<File[]>([]);
    let fileSettings = $state<FileSetting[]>([]);
    let isUploading = $state(false);
    let isProcessingPayment = $state(false);
    let printJob = $state<any>(null);
    let paymentOtp = $state<string | null>(null);
    let printDocumentNo = $state<string | null>(null);
    let cachedPrintJobs = $state<
        Array<{
            printJob: any;
            paymentOtp: string | null;
            printDocumentNo: string | null;
            cachedAt: string;
        }>
    >([]);
    let showCachedJobs = $state(false);

    // Sheet state for quick editing a single file
    let editingFileIndex = $state<number | null>(null);
    let showFileSettingsSheet = $state(false);

    const PRINT_JOB_CACHE_KEY = 'printsecure.printJob';

    // Pricing (in Rupees)
    const pricePerPageBW = $derived(
        parseFloat(shop?.normal_print_price?.toString() || '5')
    );
    const pricePerPageColor = $derived(
        parseFloat(shop?.color_print_price?.toString() || '15')
    );

    function getOriginalPages(file: File): number {
        const ext = file.name.split('.').pop()?.toLowerCase();
        if (['jpg', 'jpeg', 'png'].includes(ext || '')) return 1;
        if (ext === 'pdf')
            return Math.max(1, Math.ceil(file.size / 1024 / 100));
        return Math.max(1, Math.ceil(file.size / 1024 / 50));
    }

    function parseSpecificPagesCount(specific: string, originalPages: number): number {
        if (!specific || !specific.trim()) return originalPages;
        const selected = new Set<number>();
        const parts = specific.split(',');
        for (const part of parts) {
            const trimmed = part.trim();
            if (!trimmed) continue;
            if (trimmed.includes('-')) {
                const [startStr, endStr] = trimmed.split('-');
                const start = parseInt(startStr, 10);
                const end = parseInt(endStr, 10);
                if (!isNaN(start) && !isNaN(end) && start > 0 && end >= start) {
                    for (let p = start; p <= Math.min(end, originalPages); p++) {
                        selected.add(p);
                    }
                }
            } else {
                const p = parseInt(trimmed, 10);
                if (!isNaN(p) && p > 0 && p <= originalPages) {
                    selected.add(p);
                }
            }
        }
        return selected.size > 0 ? selected.size : Math.max(1, Math.min(parts.length, originalPages));
    }

    function getPrintedPagesForFile(file: File, setting: FileSetting): number {
        const orig = getOriginalPages(file);
        if (orig <= 1) return 1;
        if (setting.printed_pages === 'odd') return Math.ceil(orig / 2);
        if (setting.printed_pages === 'even') return Math.max(1, Math.floor(orig / 2));
        if (setting.printed_pages === 'specific') return parseSpecificPagesCount(setting.specific_pages, orig);
        return orig;
    }

    function getCostForFile(file: File, setting: FileSetting): number {
        const pages = getPrintedPagesForFile(file, setting);
        const price = setting.is_color_print ? pricePerPageColor : pricePerPageBW;
        return pages * setting.no_of_copies * price;
    }

    // Computed totals across all files
    let totalJobPages = $derived(
        files.reduce((acc, file, index) => {
            const setting = fileSettings[index] || {
                no_of_copies: 1,
                is_color_print: false,
                printed_pages: 'all',
                specific_pages: '',
            };
            return acc + (getPrintedPagesForFile(file, setting) * setting.no_of_copies);
        }, 0)
    );

    let subtotal = $derived(
        files.reduce((acc, file, index) => {
            const setting = fileSettings[index] || {
                no_of_copies: 1,
                is_color_print: false,
                printed_pages: 'all',
                specific_pages: '',
            };
            return acc + getCostForFile(file, setting);
        }, 0)
    );

    let total = $derived(subtotal.toFixed(2));

    onMount(() => {
        try {
            const cachedValue = localStorage.getItem(PRINT_JOB_CACHE_KEY);

            if (cachedValue) {
                const parsedValue = JSON.parse(cachedValue);
                cachedPrintJobs = Array.isArray(parsedValue)
                    ? parsedValue
                    : [parsedValue];
            }
        } catch (error) {
            console.error('Could not load cached print jobs:', error);
            cachedPrintJobs = [];
        }
    });

    const handleFileSelect = (event: Event) => {
        const input = event.target as HTMLInputElement;
        if (input.files) {
            const newFiles = Array.from(input.files);
            const newSettings: FileSetting[] = newFiles.map(() => ({
                no_of_copies: 1,
                is_color_print: false,
                printed_pages: 'all',
                specific_pages: '',
            }));
            files = [...files, ...newFiles];
            fileSettings = [...fileSettings, ...newSettings];
        }
        input.value = '';
    };

    const removeFile = (index: number) => {
        files = files.filter((_, i) => i !== index);
        fileSettings = fileSettings.filter((_, i) => i !== index);
        if (editingFileIndex === index) {
            editingFileIndex = null;
            showFileSettingsSheet = false;
        } else if (editingFileIndex !== null && editingFileIndex > index) {
            editingFileIndex--;
        }
    };

    const formatFileSize = (bytes: number): string => {
        if (bytes < 1024) return bytes + ' B';
        if (bytes < 1024 * 1024) return (bytes / 1024).toFixed(1) + ' KB';
        return (bytes / (1024 * 1024)).toFixed(1) + ' MB';
    };

    async function uploadFiles() {
        if (files.length === 0) return;

        isUploading = true;

        const formData = new FormData();
        files.forEach((file) => formData.append('files[]', file));
        formData.append('shop_uuid', shopUuid || '');
        formData.append('settings', JSON.stringify(fileSettings));
        formData.append('copies', (fileSettings[0]?.no_of_copies || 1).toString());
        formData.append('is_color', fileSettings.some((s) => s.is_color_print) ? '1' : '0');
        formData.append('is_double_sided', '0');

        try {
            const response = await fetch('/print/upload', {
                method: 'POST',
                body: formData,
                headers: {
                    'X-CSRF-TOKEN': $page.props.csrf_token,
                    Accept: 'application/json',
                },
            });

            const data = await response.json();

            if (data.success) {
                printJob = data.print_job;
                currentStep = 'checkout';
            } else {
                toast.error(data.message || 'Something went wrong. Please try again.', {
                    duration: 5000,
                    position: 'top-center',
                });
            }
        } catch (err) {
            console.error('Upload failed:', err);
            toast.error('Failed to upload files. Please try again.', {
                duration: 5000,
                position: 'top-center',
            });
        } finally {
            isUploading = false;
        }
    }

    async function processPayment(method: string) {
        if (!printJob) return;

        isProcessingPayment = true;

        try {
            const response = await fetch('/print/pay', {
                method: 'POST',
                body: JSON.stringify({
                    print_job_id: printJob.id,
                    payment_method: method,
                }),
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': $page.props.csrf_token,
                    Accept: 'application/json',
                },
            });

            const data = await response.json();
            const status = data.status || 'error';

            if ('success' === status) {
                paymentOtp = data.otp;
                printDocumentNo = data.doc_no;
                printJob = data.print_job;

                if (printJob) {
                    const cachedJob = {
                        printJob,
                        paymentOtp,
                        printDocumentNo,
                        cachedAt: new Date().toISOString(),
                    };

                    cachedPrintJobs = [
                        cachedJob,
                        ...cachedPrintJobs.filter(
                            (cachedEntry) =>
                                cachedEntry.printJob?.id !== printJob.id,
                        ),
                    ];

                    try {
                        localStorage.setItem(
                            PRINT_JOB_CACHE_KEY,
                            JSON.stringify(cachedPrintJobs),
                        );
                    } catch (error) {
                        console.error('Could not cache print job:', error);
                    }
                }

                currentStep = 'success';
                toast.success(
                    'Payment successful! Your collection code is ' + paymentOtp,
                    {
                        duration: 5000,
                        position: 'top-center',
                    },
                );
            } else {
                toast.error('Something went wrong. Please try again.', {
                    duration: 5000,
                    position: 'top-center',
                });
            }
        } catch (err) {
            console.error('Payment failed:', err);
            toast.error(
                'Failed to process payment. Please try again. ERROR : ' + err,
                {
                    duration: 5000,
                    position: 'top-center',
                },
            );
        } finally {
            isProcessingPayment = false;
        }
    }

    const goBack = () => {
        if (currentStep === 'settings') currentStep = 'upload';
        else if (currentStep === 'checkout') currentStep = 'settings';
    };

    const openCachedJob = (cachedJob: (typeof cachedPrintJobs)[number]) => {
        printJob = cachedJob.printJob;
        paymentOtp = cachedJob.paymentOtp;
        printDocumentNo = cachedJob.printDocumentNo;
        currentStep = 'success';
        showCachedJobs = false;
    };

    const deleteThisJobFile = async () => {
        try {
            const response = await fetch('/delete-print-job', {
                method: 'POST',
                body: JSON.stringify({
                    doc_no: printDocumentNo,
                }),
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': $page.props.csrf_token,
                    Accept: 'application/json',
                },
            });

            const data = await response.json();
            const status = data.status || 'error';

            if ('success' === status) {
                toast.success('Files are deleted successfully!', {
                    duration: 5000,
                    position: 'top-center',
                });
                return 0;
            }
            toast.error('Something went wrong. Please try again.', {
                duration: 5000,
                position: 'top-center',
            });
        } catch (err) {
            console.error('Delete failed:', err);
            toast.error(
                'Failed to delete files. Please try again. ERROR : ' + err,
                {
                    duration: 5000,
                    position: 'top-center',
                },
            );
        }
    };

    const steps = [
        { label: 'Go to the print shop' },
        { label: 'Share your Document No to find your uploaded documents' },
        {
            label: 'Share your Documents Printing Code (4 digits code) to the shop staff to print your documents.',
        },
        { label: 'Collect your printed documents' },
    ];

    const viewFilePrintingSetting = (index: number) => {
        editingFileIndex = index;
        showFileSettingsSheet = true;
    };
</script>

<AppHead title="Print Documents">
    <meta
        name="viewport"
        content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no"
    />
</AppHead>
<Toaster />
<div
    data-theme="printsecure"
    class="min-h-screen bg-gradient-to-b from-slate-50 to-white pb-12"
>
    <!-- Header -->
    <header
        class="sticky top-0 z-40 border-b border-slate-200/50 bg-white/80 px-4 py-3 backdrop-blur-xl"
    >
        <div class="mx-auto flex max-w-lg items-center gap-3">
            {#if currentStep !== 'upload' && currentStep !== 'success'}
                <button
                    onclick={goBack}
                    class="btn btn-circle btn-ghost btn-sm"
                    aria-label="Go back"
                >
                    <ArrowLeft class="h-5 w-5" />
                </button>
            {/if}

            <a href="/">
                <AppLogoIcon class="h-8 w-auto" />
            </a>
            {#if shop}
                <div class="ml-auto text-right">
                    <p class="text-xs text-slate-500">Printing at</p>
                    <p class="text-sm font-semibold text-slate-800">
                        {shop.name}
                    </p>
                </div>
            {/if}
        </div>
    </header>

    <main class="mx-auto max-w-lg px-4 py-6">
        <!-- Step Indicator -->
        {#if currentStep !== 'success'}
            <div class="mb-8 flex items-center justify-center gap-2">
                {#each ['upload', 'settings', 'checkout'] as step, i}
                    {@const isActive =
                        ['upload', 'settings', 'checkout'].indexOf(
                            currentStep,
                        ) >= i}
                    {@const isCurrent = step === currentStep}
                    <div
                        class="flex h-2 w-12 rounded-full transition-all {isActive
                            ? 'bg-gradient-to-r from-violet-500 to-indigo-600'
                            : 'bg-slate-200'} {isCurrent ? 'scale-110' : ''}"
                    ></div>
                {/each}
            </div>
        {/if}

        <!-- Step: Upload Files -->
        {#if currentStep === 'upload'}
            <div class="space-y-6">
                <div class="text-center">
                    <div
                        class="mx-auto mb-4 flex h-16 w-16 items-center justify-center rounded-2xl bg-gradient-to-br from-orange-500 to-pink-500 shadow-lg"
                    >
                        <Upload class="h-8 w-8 text-white" />
                    </div>
                    <h1 class="text-2xl font-bold text-slate-800">
                        Upload Documents
                    </h1>
                    <p class="mt-2 text-slate-600">
                        Select files you want to print
                    </p>
                </div>

                <label
                    class="flex min-h-40 cursor-pointer flex-col items-center justify-center rounded-2xl border-2 border-dashed border-slate-300 bg-slate-50 p-6 transition-colors hover:border-violet-400 hover:bg-violet-50"
                >
                    <input
                        type="file"
                        multiple
                        accept=".pdf,.doc,.docx,.jpg,.jpeg,.png"
                        onchange={handleFileSelect}
                        class="hidden"
                    />
                    <div
                        class="flex h-12 w-12 items-center justify-center rounded-xl bg-violet-100"
                    >
                        <Plus class="h-6 w-6 text-violet-600" />
                    </div>
                    <p class="mt-3 font-medium text-slate-700">
                        Tap to select files
                    </p>
                    <p class="mt-1 text-sm text-slate-500">
                        PDF, DOC, JPG, PNG (max 10MB each)
                    </p>
                </label>

                {#if files.length > 0}
                    <div class="space-y-3">
                        <div class="flex items-center justify-between">
                            <h3 class="font-semibold text-slate-800">
                                Selected Files ({files.length})
                            </h3>
                            <span class="text-xs text-slate-500">
                                Tap <Settings class="inline h-3.5 w-3.5" /> to configure
                            </span>
                        </div>
                        {#each files as file, index (file.name + file.size + index)}
                            {@const setting = fileSettings[index]}
                            <div
                                class="flex flex-col gap-2 rounded-xl border border-slate-200 bg-white p-3 shadow-sm transition hover:border-slate-300"
                            >
                                <div class="flex items-center gap-3">
                                    <div
                                        class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-slate-100"
                                    >
                                        <FileText class="h-5 w-5 text-slate-600" />
                                    </div>
                                    <div class="min-w-0 flex-1">
                                        <p
                                            class="truncate text-sm font-medium text-slate-800"
                                        >
                                            {file.name}
                                        </p>
                                        <p class="text-xs text-slate-500">
                                            {formatFileSize(file.size)} • {getOriginalPages(file)} {getOriginalPages(file) === 1 ? 'page' : 'pages'}
                                        </p>
                                    </div>

                                    <button
                                        type="button"
                                        title="Configure settings"
                                        onclick={() =>
                                            viewFilePrintingSetting(index)}
                                        class="btn btn-circle btn-ghost btn-sm text-slate-600 hover:text-violet-600"
                                    >
                                        <Settings class="h-4 w-4" />
                                    </button>

                                    <button
                                        type="button"
                                        title="Remove file"
                                        onclick={() => removeFile(index)}
                                        class="btn btn-circle btn-ghost btn-sm text-slate-400 hover:text-red-500"
                                    >
                                        <Trash2 class="h-4 w-4" />
                                    </button>
                                </div>

                                {#if setting}
                                    <div class="flex flex-wrap items-center gap-1.5 pt-1 text-xs">
                                        <span class="rounded-md bg-slate-100 px-2 py-0.5 font-medium text-slate-700">
                                            {setting.no_of_copies} {setting.no_of_copies > 1 ? 'copies' : 'copy'}
                                        </span>
                                        <span class="rounded-md px-2 py-0.5 font-medium {setting.is_color_print ? 'bg-orange-100 text-orange-700' : 'bg-slate-100 text-slate-600'}">
                                            {setting.is_color_print ? 'Color' : 'B&W'}
                                        </span>
                                        <span class="rounded-md bg-violet-100 px-2 py-0.5 font-medium text-violet-700">
                                            {setting.printed_pages === 'all'
                                                ? 'All pages'
                                                : setting.printed_pages === 'odd'
                                                  ? 'Odd pages'
                                                  : setting.printed_pages === 'even'
                                                    ? 'Even pages'
                                                    : `Pages: ${setting.specific_pages || 'all'}`}
                                        </span>
                                        <span class="ml-auto font-semibold text-slate-700">
                                            ₹{getCostForFile(file, setting).toFixed(2)}
                                        </span>
                                    </div>
                                {/if}
                            </div>
                        {/each}
                    </div>

                    <!-- Summary & Proceed to Settings -->
                    <div class="rounded-2xl bg-gradient-to-br from-slate-100 to-slate-50 p-4">
                        <div class="flex items-center justify-between">
                            <span class="text-sm text-slate-600">Estimated Total</span>
                            <span class="text-2xl font-bold text-slate-800">₹{total}</span>
                        </div>
                        <p class="mt-1 text-xs text-slate-500">
                            {files.length} {files.length === 1 ? 'file' : 'files'} • {totalJobPages} total pages to print
                        </p>
                    </div>

                    <button
                        type="button"
                        onclick={() => (currentStep = 'settings')}
                        class="btn btn-lg w-full gap-2 bg-gradient-to-r from-violet-500 to-indigo-600 text-white shadow-lg"
                    >
                        Configure Print Settings
                        <ChevronRight class="h-5 w-5" />
                    </button>
                {/if}
            </div>
        {/if}

        <!-- Step: Print Settings (Each Upload Settings) -->
        {#if currentStep === 'settings'}
            <div class="space-y-6">
                <div class="text-center">
                    <div
                        class="mx-auto mb-4 flex h-16 w-16 items-center justify-center rounded-2xl bg-gradient-to-br from-emerald-500 to-teal-500 shadow-lg"
                    >
                        <Printer class="h-8 w-8 text-white" />
                    </div>
                    <h1 class="text-2xl font-bold text-slate-800">
                        Print Settings
                    </h1>
                    <p class="mt-2 text-slate-600">
                        Configure copies, color, and pages for each document
                    </p>
                </div>

                <div class="space-y-5">
                    {#each files as file, index (file.name + file.size + index)}
                        {@const setting = fileSettings[index]}
                        {#if setting}
                            <div
                                class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm space-y-4"
                            >
                                <!-- File Header -->
                                <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                                    <div class="flex items-center gap-2.5 min-w-0">
                                        <div class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-violet-100 text-xs font-bold text-violet-700">
                                            #{index + 1}
                                        </div>
                                        <div class="min-w-0">
                                            <p class="truncate text-sm font-semibold text-slate-800">
                                                {file.name}
                                            </p>
                                            <p class="text-xs text-slate-500">
                                                {formatFileSize(file.size)} • {getOriginalPages(file)} original {getOriginalPages(file) === 1 ? 'page' : 'pages'}
                                            </p>
                                        </div>
                                    </div>
                                    <button
                                        type="button"
                                        title="Remove file"
                                        onclick={() => removeFile(index)}
                                        class="btn btn-circle btn-ghost btn-xs text-slate-400 hover:text-red-500"
                                    >
                                        <Trash2 class="h-3.5 w-3.5" />
                                    </button>
                                </div>

                                <!-- 1. Number of Copies -->
                                <div>
                                    <div class="mb-2 flex items-center justify-between text-xs font-semibold text-slate-700">
                                        <span class="flex items-center gap-1.5">
                                            <Copy class="h-3.5 w-3.5 text-violet-600" />
                                            Number of Copies
                                        </span>
                                        <span class="font-bold text-slate-900">{setting.no_of_copies}</span>
                                    </div>
                                    <div class="flex items-center justify-between rounded-xl bg-slate-50 p-2">
                                        <span class="text-xs text-slate-500">Copies to print</span>
                                        <div class="flex items-center gap-2">
                                            <button
                                                type="button"
                                                onclick={() =>
                                                    (setting.no_of_copies = Math.max(1, setting.no_of_copies - 1))}
                                                class="btn btn-circle btn-outline btn-xs"
                                                aria-label="Decrease copies"
                                            >
                                                <Minus class="h-3 w-3" />
                                            </button>
                                            <span class="w-8 text-center text-sm font-bold text-slate-800">
                                                {setting.no_of_copies}
                                            </span>
                                            <button
                                                type="button"
                                                onclick={() =>
                                                    (setting.no_of_copies = Math.min(100, setting.no_of_copies + 1))}
                                                class="btn btn-circle btn-outline btn-xs"
                                                aria-label="Increase copies"
                                            >
                                                <Plus class="h-3 w-3" />
                                            </button>
                                        </div>
                                    </div>
                                </div>

                                <!-- 2. Color vs Black & White -->
                                <div>
                                    <div class="mb-2 flex items-center justify-between text-xs font-semibold text-slate-700">
                                        <span class="flex items-center gap-1.5">
                                            <Palette class="h-3.5 w-3.5 text-violet-600" />
                                            Print Color
                                        </span>
                                        <span class="text-xs text-slate-500">
                                            {setting.is_color_print ? `Color (₹${pricePerPageColor}/pg)` : `B&W (₹${pricePerPageBW}/pg)`}
                                        </span>
                                    </div>
                                    <div class="grid grid-cols-2 gap-2">
                                        <button
                                            type="button"
                                            onclick={() => (setting.is_color_print = false)}
                                            class="flex items-center gap-2 rounded-xl border-2 p-2.5 text-left transition {!setting.is_color_print
                                                ? 'border-violet-500 bg-violet-50/60 font-semibold text-violet-900'
                                                : 'border-slate-200 bg-white text-slate-700 hover:border-slate-300'}"
                                        >
                                            <div class="flex h-7 w-7 items-center justify-center rounded-lg bg-slate-200 text-slate-700">
                                                <FileStack class="h-4 w-4" />
                                            </div>
                                            <div class="text-xs">
                                                <p class="font-semibold">Black & White</p>
                                                <p class="text-[10px] text-slate-500">₹{pricePerPageBW}/page</p>
                                            </div>
                                        </button>

                                        <button
                                            type="button"
                                            onclick={() => (setting.is_color_print = true)}
                                            class="flex items-center gap-2 rounded-xl border-2 p-2.5 text-left transition {setting.is_color_print
                                                ? 'border-violet-500 bg-violet-50/60 font-semibold text-violet-900'
                                                : 'border-slate-200 bg-white text-slate-700 hover:border-slate-300'}"
                                        >
                                            <div class="flex h-7 w-7 items-center justify-center rounded-lg bg-gradient-to-br from-orange-400 to-pink-500 text-white">
                                                <Palette class="h-4 w-4" />
                                            </div>
                                            <div class="text-xs">
                                                <p class="font-semibold">Color</p>
                                                <p class="text-[10px] text-slate-500">₹{pricePerPageColor}/page</p>
                                            </div>
                                        </button>
                                    </div>
                                </div>

                                <!-- 3. Printed Pages Selection: all, specific, odd, even -->
                                <div>
                                    <div class="mb-2 flex items-center justify-between text-xs font-semibold text-slate-700">
                                        <span class="flex items-center gap-1.5">
                                            <BookOpen class="h-3.5 w-3.5 text-violet-600" />
                                            Printed Pages
                                        </span>
                                        <span class="text-xs text-violet-600 font-medium">
                                            {getPrintedPagesForFile(file, setting)} of {getOriginalPages(file)} {getOriginalPages(file) === 1 ? 'page' : 'pages'}
                                        </span>
                                    </div>
                                    <div class="grid grid-cols-4 gap-1.5">
                                        {#each [
                                            { id: 'all', label: 'All' },
                                            { id: 'odd', label: 'Odd' },
                                            { id: 'even', label: 'Even' },
                                            { id: 'specific', label: 'Specific' },
                                        ] as opt}
                                            <button
                                                type="button"
                                                onclick={() => (setting.printed_pages = opt.id as any)}
                                                class="rounded-lg border px-2 py-2 text-center text-xs font-medium transition {setting.printed_pages === opt.id
                                                    ? 'border-violet-600 bg-violet-600 text-white shadow-sm'
                                                    : 'border-slate-200 bg-slate-50 text-slate-700 hover:bg-slate-100'}"
                                            >
                                                {opt.label}
                                            </button>
                                        {/each}
                                    </div>

                                    <!-- Specific Pages Input -->
                                    {#if setting.printed_pages === 'specific'}
                                        <div class="mt-2.5 rounded-xl border border-violet-200 bg-violet-50/50 p-2.5 space-y-1.5">
                                            <label for={`page-range-${index}`} class="block text-xs font-medium text-slate-700">
                                                Page range or numbers:
                                            </label>
                                            <input
                                                id={`page-range-${index}`}
                                                type="text"
                                                bind:value={setting.specific_pages}
                                                placeholder="e.g. 1-3, 5, 8-10"
                                                class="input input-sm w-full rounded-lg border border-slate-300 bg-white px-3 text-xs focus:border-violet-500 focus:outline-none"
                                            />
                                            <p class="text-[11px] text-slate-500">
                                                Enter page numbers and/or page ranges separated by commas.
                                            </p>
                                        </div>
                                    {/if}
                                </div>

                                <!-- File Subtotal summary footer -->
                                <div class="flex items-center justify-between rounded-xl bg-slate-50 px-3 py-2 text-xs">
                                    <span class="text-slate-500">
                                        {getPrintedPagesForFile(file, setting)} {getPrintedPagesForFile(file, setting) === 1 ? 'page' : 'pages'} × {setting.no_of_copies} {setting.no_of_copies === 1 ? 'copy' : 'copies'}
                                    </span>
                                    <span class="font-bold text-slate-800">
                                        ₹{getCostForFile(file, setting).toFixed(2)}
                                    </span>
                                </div>
                            </div>
                        {/if}
                    {/each}
                </div>

                <!-- Summary Preview -->
                <div
                    class="rounded-2xl bg-gradient-to-br from-slate-100 to-slate-50 p-4"
                >
                    <div class="flex items-center justify-between">
                        <span class="text-slate-600">Estimated Total</span>
                        <span class="text-2xl font-bold text-slate-800"
                            >₹{total}</span
                        >
                    </div>
                    <p class="mt-1 text-sm text-slate-500">
                        {files.length} {files.length === 1 ? 'file' : 'files'} • {totalJobPages} total pages
                    </p>
                </div>

                <button
                    onclick={uploadFiles}
                    disabled={isUploading || files.length === 0}
                    class="btn btn-lg w-full gap-2 bg-gradient-to-r from-violet-500 to-indigo-600 text-white shadow-lg disabled:opacity-50"
                >
                    {#if isUploading}
                        <Loader2 class="h-5 w-5 animate-spin" />
                        Uploading...
                    {:else}
                        <ShoppingCart class="h-5 w-5" />
                        Proceed to Checkout
                    {/if}
                </button>
            </div>
        {/if}

        <!-- Step: Checkout -->
        {#if currentStep === 'checkout' && printJob}
            <div class="space-y-6">
                <div class="text-center">
                    <div
                        class="mx-auto mb-4 flex h-16 w-16 items-center justify-center rounded-2xl bg-gradient-to-br from-violet-500 to-indigo-600 shadow-lg"
                    >
                        <ShoppingCart class="h-8 w-8 text-white" />
                    </div>
                    <h1 class="text-2xl font-bold text-slate-800">Checkout</h1>
                    <p class="mt-2 text-slate-600">
                        Review and pay for your print job
                    </p>
                </div>

                <!-- Order Summary -->
                <div
                    class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm"
                >
                    <h3 class="mb-4 font-semibold text-slate-800">
                        Order Summary
                    </h3>

                    <!-- Attachments List Breakdown -->
                    <div class="space-y-3 divide-y divide-slate-100">
                        {#each printJob?.attachments || [] as attachment, i}
                            <div class="pt-3 first:pt-0">
                                <div class="flex items-center justify-between text-sm">
                                    <span class="truncate font-medium text-slate-800 max-w-[200px]">
                                        {attachment.filename}
                                    </span>
                                    <span class="font-semibold text-slate-800">
                                        ₹{attachment.total_cost ?? '0.00'}
                                    </span>
                                </div>
                                <div class="mt-1 flex flex-wrap items-center gap-1.5 text-xs text-slate-500">
                                    <span class="rounded bg-slate-100 px-1.5 py-0.5">
                                        {attachment.no_of_copies ?? 1} {(attachment.no_of_copies ?? 1) > 1 ? 'copies' : 'copy'}
                                    </span>
                                    <span class="rounded px-1.5 py-0.5 {attachment.is_color_print ? 'bg-orange-100 text-orange-700' : 'bg-slate-100 text-slate-600'}">
                                        {attachment.is_color_print ? 'Color' : 'B&W'}
                                    </span>
                                    <span class="rounded bg-violet-100 px-1.5 py-0.5 text-violet-700">
                                        {attachment.printed_pages === 'specific'
                                            ? `Pages: ${attachment.specific_pages || 'all'}`
                                            : attachment.printed_pages === 'odd'
                                              ? 'Odd pages'
                                              : attachment.printed_pages === 'even'
                                                ? 'Even pages'
                                                : 'All pages'}
                                    </span>
                                    <span class="text-slate-400">
                                        ({attachment.total_pages ?? 1} {(attachment.total_pages ?? 1) > 1 ? 'pages' : 'page'})
                                    </span>
                                </div>
                            </div>
                        {/each}
                    </div>

                    <div class="my-4 border-t border-slate-200"></div>

                    <div class="space-y-2 text-sm">
                        <div class="flex justify-between">
                            <span class="text-slate-600">Total Files</span>
                            <span class="font-medium text-slate-800">
                                {printJob?.attachments?.length || files?.length || 0}
                            </span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-slate-600">Total Pages to Print</span>
                            <span class="font-medium text-slate-800">
                                {printJob?.total_pages || totalJobPages || 0}
                            </span>
                        </div>
                        <div
                            class="flex justify-between pt-2 text-lg font-bold text-slate-800 border-t border-slate-100"
                        >
                            <span>Total</span>
                            <span class="text-violet-600">₹{printJob?.total_cost ?? total}</span>
                        </div>
                    </div>
                </div>

                <!-- Payment Methods -->
                <div class="space-y-3">
                    <h3 class="font-semibold text-slate-800">
                        Select Payment Method
                    </h3>

                    <!-- Pay with Cash -->
                    <button
                        onclick={() => processPayment('cash')}
                        disabled={isProcessingPayment}
                        class="btn btn-lg w-full gap-3 border-2 border-slate-200 bg-white text-slate-800 hover:border-violet-300 hover:bg-violet-50"
                    >
                        {#if isProcessingPayment}
                            <Loader2 class="h-5 w-5 animate-spin" />
                        {:else}
                            <IndianRupee class="h-5 w-5 text-slate-600" />
                            Pay with Cash
                        {/if}
                    </button>
                </div>
            </div>
        {/if}

        <!-- Step: Success -->
        {#if 'success' === currentStep}
            <div class="space-y-8 py-8 text-center">
                <div
                    class="mx-auto flex h-24 w-24 items-center justify-center rounded-full bg-gradient-to-br from-emerald-500 to-teal-500 shadow-xl"
                >
                    <CheckCircle class="h-12 w-12 text-white" />
                </div>

                <div>
                    <h1 class="text-3xl font-bold text-slate-800">
                        Payment Successful!
                    </h1>
                    <p class="mt-2 text-slate-600">
                        Your print job has been submitted.
                    </p>
                </div>

                <div
                    class="rounded-2xl border border-slate-200 bg-slate-50 p-4 text-left text-sm"
                >
                    <p
                        class="mb-2 text-sm font-semibold text-slate-800 text-center"
                    >
                        Your Document No
                    </p>

                    <div class="flex justify-center gap-3">
                        {#each printDocumentNo?.toString() || '----' as digit}
                            <span
                                class="flex h-14 w-12 items-center justify-center rounded-xl bg-white/20 text-3xl font-bold"
                            >
                                {digit}
                            </span>
                        {/each}
                    </div>
                    <p class="mb-2 text-sm text-slate-600 text-center">
                        Use this code to track your print job and for any
                        support inquiries.
                    </p>
                </div>

                <!-- OTP Display -->
                <div
                    class="rounded-2xl bg-gradient-to-br from-violet-500 to-indigo-600 p-6 text-white shadow-xl"
                >
                    <p class="mb-2 text-sm text-white/80">
                        Your Documents Printing Code
                    </p>
                    <div class="flex justify-center gap-3">
                        {#each paymentOtp?.toString() || '----' as digit}
                            <span
                                class="flex h-14 w-12 items-center justify-center rounded-xl bg-white/20 text-3xl font-bold"
                            >
                                {digit}
                            </span>
                        {/each}
                    </div>
                    <p class="mt-4 text-sm text-white/80">
                        Show this code at the shop to print your documents.
                        Without this code they can't able to open and print your
                        documents.
                    </p>
                </div>
                <div
                    class="rounded-2xl border border-slate-200 bg-slate-50 p-4 text-left text-sm"
                >
                    <h4 class="mb-2 font-semibold text-slate-800">
                        What's Next?
                    </h4>
                    <ul class="space-y-2 text-slate-600">
                        {#each steps as step, index}
                            <li class="flex gap-3">
                                <div class="badge p-2 badge-primary badge-soft">
                                    {index + 1}
                                </div>
                                <div class="text-wrap">{step.label}</div>
                            </li>
                        {/each}
                    </ul>
                </div>

                <div
                    class="rounded-2xl border border-red-200 bg-red-50 p-4 text-left text-sm text-red-700 shadow-sm"
                >
                    <div class="flex items-center gap-3">
                        <AlertTriangle class="h-5 w-5 text-red-500" />
                        <h4 class="font-semibold text-red-800">Important</h4>
                    </div>
                    <p class="mt-2 text-sm text-red-700">
                        If you have collected the documents, Please delete the
                        job to free up space.
                    </p>
                    <button
                        type="button"
                        class="btn btn-lg w-full shadow-lg bg-red-700 text-white my-2"
                        onclick={() => deleteThisJobFile()}
                    >
                        Yes, delete it.
                    </button>
                </div>

                <div class="space-y-3">
                    <a
                        href="/"
                        class="btn btn-lg w-full bg-gradient-to-r from-violet-500 to-indigo-600 text-white shadow-lg"
                    >
                        Back to Home
                    </a>
                    <button
                        onclick={() => (currentStep = 'upload')}
                        class="btn btn-ghost w-full"
                    >
                        Print More Documents
                    </button>
                </div>
            </div>
        {/if}
    </main>

    <!-- Quick File Setting Bottom Sheet (from Upload Step) -->
    {#if showFileSettingsSheet && editingFileIndex !== null && files[editingFileIndex] && fileSettings[editingFileIndex]}
        {@const file = files[editingFileIndex]}
        {@const setting = fileSettings[editingFileIndex]}
        <div class="fixed inset-0 z-50">
            <!-- Backdrop -->
            <button
                class="absolute inset-0 bg-black/50 backdrop-blur-sm transition-opacity"
                onclick={() => (showFileSettingsSheet = false)}
                aria-label="Close"
            ></button>

            <!-- Sheet -->
            <div
                class="absolute inset-x-0 bottom-0 max-h-[85vh] overflow-y-auto animate-slide-up rounded-t-3xl bg-white p-6 shadow-2xl"
            >
                <div class="mx-auto max-w-lg">
                    <!-- Handle -->
                    <div
                        class="mx-auto mb-4 h-1 w-12 rounded-full bg-slate-300"
                    ></div>

                    <!-- Header -->
                    <div class="mb-5 flex items-center justify-between">
                        <div class="min-w-0 pr-4">
                            <h3 class="truncate text-lg font-bold text-slate-800">
                                {file.name}
                            </h3>
                            <p class="text-xs text-slate-500">
                                {getOriginalPages(file)} original {getOriginalPages(file) === 1 ? 'page' : 'pages'} • {formatFileSize(file.size)}
                            </p>
                        </div>
                        <button
                            onclick={() => (showFileSettingsSheet = false)}
                            class="btn btn-circle btn-ghost btn-sm"
                            aria-label="Close"
                        >
                            <X class="h-5 w-5" />
                        </button>
                    </div>

                    <div class="space-y-4">
                        <!-- Copies -->
                        <div class="rounded-xl border border-slate-200 p-3">
                            <div class="mb-2 flex items-center justify-between text-xs font-semibold text-slate-700">
                                <span class="flex items-center gap-1.5">
                                    <Copy class="h-3.5 w-3.5 text-violet-600" />
                                    Number of Copies
                                </span>
                                <span class="font-bold text-slate-900">{setting.no_of_copies}</span>
                            </div>
                            <div class="flex items-center justify-between rounded-lg bg-slate-50 p-2">
                                <span class="text-xs text-slate-500">Copies</span>
                                <div class="flex items-center gap-2">
                                    <button
                                        type="button"
                                        onclick={() =>
                                            (setting.no_of_copies = Math.max(1, setting.no_of_copies - 1))}
                                        class="btn btn-circle btn-outline btn-xs"
                                        aria-label="Decrease copies"
                                    >
                                        <Minus class="h-3 w-3" />
                                    </button>
                                    <span class="w-8 text-center text-sm font-bold text-slate-800">
                                        {setting.no_of_copies}
                                    </span>
                                    <button
                                        type="button"
                                        onclick={() =>
                                            (setting.no_of_copies = Math.min(100, setting.no_of_copies + 1))}
                                        class="btn btn-circle btn-outline btn-xs"
                                        aria-label="Increase copies"
                                    >
                                        <Plus class="h-3 w-3" />
                                    </button>
                                </div>
                            </div>
                        </div>

                        <!-- Color -->
                        <div class="rounded-xl border border-slate-200 p-3">
                            <div class="mb-2 flex items-center justify-between text-xs font-semibold text-slate-700">
                                <span class="flex items-center gap-1.5">
                                    <Palette class="h-3.5 w-3.5 text-violet-600" />
                                    Print Color
                                </span>
                            </div>
                            <div class="grid grid-cols-2 gap-2">
                                <button
                                    type="button"
                                    onclick={() => (setting.is_color_print = false)}
                                    class="flex items-center gap-2 rounded-xl border-2 p-2.5 text-left transition {!setting.is_color_print
                                        ? 'border-violet-500 bg-violet-50/60 font-semibold text-violet-900'
                                        : 'border-slate-200 bg-white text-slate-700'}"
                                >
                                    <div class="flex h-7 w-7 items-center justify-center rounded-lg bg-slate-200 text-slate-700">
                                        <FileStack class="h-4 w-4" />
                                    </div>
                                    <div class="text-xs">
                                        <p class="font-semibold">Black & White</p>
                                        <p class="text-[10px] text-slate-500">₹{pricePerPageBW}/page</p>
                                    </div>
                                </button>

                                <button
                                    type="button"
                                    onclick={() => (setting.is_color_print = true)}
                                    class="flex items-center gap-2 rounded-xl border-2 p-2.5 text-left transition {setting.is_color_print
                                        ? 'border-violet-500 bg-violet-50/60 font-semibold text-violet-900'
                                        : 'border-slate-200 bg-white text-slate-700'}"
                                >
                                    <div class="flex h-7 w-7 items-center justify-center rounded-lg bg-gradient-to-br from-orange-400 to-pink-500 text-white">
                                        <Palette class="h-4 w-4" />
                                    </div>
                                    <div class="text-xs">
                                        <p class="font-semibold">Color</p>
                                        <p class="text-[10px] text-slate-500">₹{pricePerPageColor}/page</p>
                                    </div>
                                </button>
                            </div>
                        </div>

                        <!-- Printed Pages -->
                        <div class="rounded-xl border border-slate-200 p-3">
                            <div class="mb-2 flex items-center justify-between text-xs font-semibold text-slate-700">
                                <span class="flex items-center gap-1.5">
                                    <BookOpen class="h-3.5 w-3.5 text-violet-600" />
                                    Printed Pages
                                </span>
                                <span class="text-xs text-violet-600 font-medium">
                                    {getPrintedPagesForFile(file, setting)} of {getOriginalPages(file)} pages
                                </span>
                            </div>
                            <div class="grid grid-cols-4 gap-1.5">
                                {#each [
                                    { id: 'all', label: 'All' },
                                    { id: 'odd', label: 'Odd' },
                                    { id: 'even', label: 'Even' },
                                    { id: 'specific', label: 'Specific' },
                                ] as opt}
                                    <button
                                        type="button"
                                        onclick={() => (setting.printed_pages = opt.id as any)}
                                        class="rounded-lg border px-2 py-2 text-center text-xs font-medium transition {setting.printed_pages === opt.id
                                            ? 'border-violet-600 bg-violet-600 text-white shadow-sm'
                                            : 'border-slate-200 bg-slate-50 text-slate-700 hover:bg-slate-100'}"
                                    >
                                        {opt.label}
                                    </button>
                                {/each}
                            </div>

                            {#if setting.printed_pages === 'specific'}
                                <div class="mt-2.5 rounded-xl border border-violet-200 bg-violet-50/50 p-2.5 space-y-1.5">
                                    <label for="modal-page-range" class="block text-xs font-medium text-slate-700">
                                        Page numbers or ranges:
                                    </label>
                                    <input
                                        id="modal-page-range"
                                        type="text"
                                        bind:value={setting.specific_pages}
                                        placeholder="e.g. 1-3, 5, 8-10"
                                        class="input input-sm w-full rounded-lg border border-slate-300 bg-white px-3 text-xs focus:border-violet-500 focus:outline-none"
                                    />
                                </div>
                            {/if}
                        </div>

                        <!-- Cost summary & Done button -->
                        <div class="flex items-center justify-between rounded-xl bg-slate-100 px-4 py-3 text-sm">
                            <span class="text-slate-600">Cost for this file</span>
                            <span class="font-bold text-slate-900">
                                ₹{getCostForFile(file, setting).toFixed(2)}
                            </span>
                        </div>

                        <button
                            type="button"
                            onclick={() => (showFileSettingsSheet = false)}
                            class="btn btn-primary w-full"
                        >
                            Done
                        </button>
                    </div>
                </div>
            </div>
        </div>
    {/if}

    {#if currentStep === 'upload' && showCachedJobs}
        <div class="fixed inset-0 z-50">
            <button
                type="button"
                class="absolute inset-0 bg-black/50 backdrop-blur-sm"
                aria-label="Close saved print jobs"
                onclick={() => (showCachedJobs = false)}
            ></button>

            <div
                class="absolute inset-x-0 bottom-0 max-h-[75vh] overflow-y-auto rounded-t-3xl bg-white p-6 shadow-2xl"
            >
                <div class="mx-auto max-w-lg">
                    <div class="mb-5 flex items-center justify-between">
                        <div>
                            <h2 class="text-xl font-bold text-slate-800">
                                Saved Print Jobs
                            </h2>
                            <p class="mt-1 text-sm text-slate-500">
                                {cachedPrintJobs.length} job{cachedPrintJobs.length ===
                                1
                                    ? ''
                                    : 's'} stored in this browser
                            </p>
                        </div>
                        <button
                            type="button"
                            class="btn btn-circle btn-ghost btn-sm"
                            aria-label="Close saved print jobs"
                            onclick={() => (showCachedJobs = false)}
                        >
                            <X class="h-5 w-5" />
                        </button>
                    </div>

                    <div class="space-y-3">
                        {#each cachedPrintJobs as cachedJob, index (cachedJob.printJob?.id ?? cachedJob.cachedAt)}
                            <button
                                type="button"
                                class="flex w-full items-center justify-between rounded-2xl border border-slate-200 bg-slate-50 p-4 text-left transition-colors hover:border-violet-300 hover:bg-violet-50"
                                onclick={() => openCachedJob(cachedJob)}
                            >
                                <span>
                                    <span
                                        class="block font-semibold text-slate-800"
                                    >
                                        Document #{cachedJob.printDocumentNo ??
                                            'NA'}
                                    </span>
                                    <span
                                        class="mt-1 block text-sm text-slate-500"
                                    >
                                        Print Code #{cachedJob.paymentOtp ??
                                            'Unavailable'}
                                    </span>
                                    <span
                                        class="mt-1 block text-sm text-slate-500"
                                    >
                                        Total: ₹{cachedJob.printJob
                                            ?.total_cost ?? 0}
                                    </span>
                                </span>
                                <ChevronRight class="h-5 w-5 text-slate-400" />
                            </button>
                        {/each}
                    </div>
                </div>
            </div>
        </div>
    {/if}
</div>

<style>
    @keyframes slide-up {
        from {
            transform: translateY(100%);
            opacity: 0;
        }
        to {
            transform: translateY(0);
            opacity: 1;
        }
    }

    .animate-slide-up {
        animation: slide-up 0.3s ease-out;
    }
</style>
