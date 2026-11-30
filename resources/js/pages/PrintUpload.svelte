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
    } from 'lucide-svelte';
    import { onMount } from 'svelte';
    import toast, { Toaster } from 'svelte-french-toast';
    import AppHead from '@/components/AppHead.svelte';
    import AppLogoIcon from '@/components/AppLogoIcon.svelte';
    import { Settings } from '@lucide/svelte';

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
    let currentStep = $state<'upload' | 'settings' | 'checkout' | 'success'>(
        'upload',
    );
    let files = $state<File[]>([]);
    let fileSettings = $state<
        Array<{
            copies: number;
            is_color: boolean;
            double_sided: boolean;
            orientation: 'portrait' | 'landscape';
            paper_size: 'A4' | 'A3';
            file_index: number;
            pages: string;
        }>
    >([]);
    let copies = $state(1);
    let isColor = $state(false);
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

    const PRINT_JOB_CACHE_KEY = 'printsecure.printJob';

    // Bottom sheet states
    let showColorSheet = $state(false);

    // Pricing (in Rupees)
    const pricePerPageBW = $state(
        parseFloat(shop?.normal_print_price?.toString() || '0'),
    );
    const pricePerPageColor = $state(
        parseFloat(shop?.color_print_price?.toString() || '0'),
    );

    // Computed
    let estimatedPages = $derived(
        files.reduce((acc, file) => {
            const ext = file.name.split('.').pop()?.toLowerCase();
            if (['jpg', 'jpeg', 'png'].includes(ext || '')) return acc + 1;
            if (ext === 'pdf')
                return acc + Math.max(1, Math.ceil(file.size / 1024 / 100));
            return acc + Math.max(1, Math.ceil(file.size / 1024 / 50));
        }, 0),
    );

    let subtotal = $derived.by(() => {
        console.log('Estimated Pages:', estimatedPages);
        console.log('Copies:', copies);
        console.log('Is Color:', isColor);
        console.log('Price Per Page BW:', pricePerPageBW);
        console.log('Price Per Page Color:', pricePerPageColor);

        const price = isColor ? pricePerPageColor : pricePerPageBW;
        const totalPages = estimatedPages * copies;
        const total = totalPages * price;

        console.log('Total:', total.toFixed(0));
        return total;
    });
    let total = $derived(subtotal.toFixed(2));

    $inspect(
        files,
        copies,
        isColor,
        estimatedPages,
        subtotal,
        total,
        pricePerPageBW,
        pricePerPageColor,
    );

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
            files = [...files, ...Array.from(input.files)];
        }
        input.value = '';
    };

    const removeFile = (index: number) => {
        files = files.filter((_, i) => i !== index);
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
        formData.append('copies', copies.toString());
        formData.append('is_color', isColor ? '1' : '0');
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
                toast.error('Something went wrong. Please try again.', {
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
            console.log('Payment response:', data);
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
            console.error('Payment failed:', err);
            toast.error(
                'Failed to process payment. Please try again. ERROR : ' + err,
                {
                    duration: 5000,
                    position: 'top-center',
                },
            );
        } finally {
            console.log('Delete print job request completed');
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
        console.log('[viewFilePrintingSetting] file index', index);
        currentStep = 'settings';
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
    class="min-h-screen bg-gradient-to-b from-slate-50 to-white"
>
    <!-- Header -->
    <header
        class="sticky top-0 z-50 border-b border-slate-200/50 bg-white/80 px-4 py-3 backdrop-blur-xl"
    >
        <div class="mx-auto flex max-w-lg items-center gap-3">
            {#if currentStep !== 'upload' && currentStep !== 'success'}
                <button
                    onclick={goBack}
                    class="btn btn-circle btn-ghost btn-sm"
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
                        <h3 class="font-semibold text-slate-800">
                            Selected Files ({files.length})
                        </h3>
                        {#each files as file, index (file.name + file.size + index)}
                            <div
                                class="flex items-center gap-3 rounded-xl border border-slate-200 bg-white p-3 shadow-sm"
                            >
                                <div
                                    class="flex h-10 w-10 items-center justify-center rounded-lg bg-slate-100"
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
                                        {formatFileSize(file.size)}
                                    </p>
                                </div>

                                <button
                                    type="button"
                                    onclick={() =>
                                        viewFilePrintingSetting(index)}
                                    class="btn btn-circle btn-ghost btn-sm"
                                >
                                    <Settings class="h-4 w-4" />
                                </button>

                                <!-- <button
                                    type="button"
                                    onclick={() => removeFile(index)}
                                    class="btn btn-circle btn-ghost btn-sm text-red-500"
                                >
                                    <Trash2 class="h-4 w-4" />
                                </button> -->
                            </div>
                        {/each}
                    </div>

                    <button
                        type="button"
                        onclick={() => (currentStep = 'settings')}
                        class="btn btn-lg w-full gap-2 bg-gradient-to-r from-violet-500 to-indigo-600 text-white shadow-lg"
                    >
                        Continue
                        <span class="badge badge-sm bg-white/20 text-white">
                            {estimatedPages} pages
                        </span>
                    </button>
                {/if}
            </div>
        {/if}

        <!-- Step: Print Settings -->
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
                        Customize your print options
                    </p>
                </div>

                <div class="space-y-4">
                    <!-- Copies -->
                    <div
                        class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm"
                    >
                        <div class="flex items-center gap-3">
                            <div
                                class="flex h-10 w-10 items-center justify-center rounded-xl bg-violet-100"
                            >
                                <Copy class="h-5 w-5 text-violet-600" />
                            </div>
                            <div class="flex-1">
                                <p class="font-semibold text-slate-800">
                                    Number of Copies
                                </p>
                                <p class="text-sm text-slate-500">
                                    How many copies do you need?
                                </p>
                            </div>
                            <div class="flex items-center gap-2">
                                <button
                                    onclick={() =>
                                        (copies = Math.max(1, copies - 1))}
                                    class="btn btn-circle btn-outline btn-sm"
                                >
                                    <Minus class="h-4 w-4" />
                                </button>
                                <span
                                    class="w-8 text-center text-lg font-bold text-slate-800"
                                    >{copies}</span
                                >
                                <button
                                    onclick={() =>
                                        (copies = Math.min(100, copies + 1))}
                                    class="btn btn-circle btn-outline btn-sm"
                                >
                                    <Plus class="h-4 w-4" />
                                </button>
                            </div>
                        </div>
                    </div>

                    <!-- Color -->
                    <button
                        onclick={() => (showColorSheet = true)}
                        class="w-full rounded-2xl border border-slate-200 bg-white p-4 shadow-sm transition-all hover:border-violet-300 hover:shadow-md active:scale-[0.98]"
                    >
                        <div class="flex items-center gap-3">
                            <div
                                class="flex h-10 w-10 items-center justify-center rounded-xl {isColor
                                    ? 'bg-gradient-to-br from-orange-400 to-pink-500'
                                    : 'bg-slate-200'}"
                            >
                                <Palette
                                    class="h-5 w-5 {isColor
                                        ? 'text-white'
                                        : 'text-slate-600'}"
                                />
                            </div>
                            <div class="flex-1 text-left">
                                <p class="font-semibold text-slate-800">
                                    Color Printing
                                </p>
                                <p class="text-sm text-slate-500">
                                    {isColor
                                        ? `Color • ₹${shop?.color_print_price}/page`
                                        : `Black & White • ₹${shop?.normal_print_price}/page`}
                                </p>
                            </div>
                            <ChevronRight class="h-5 w-5 text-slate-400" />
                        </div>
                    </button>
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
                        {estimatedPages} pages × {copies} copies
                    </p>
                </div>

                <button
                    onclick={uploadFiles}
                    disabled={isUploading}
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

                    <div class="space-y-3 text-sm">
                        <div class="flex justify-between">
                            <span class="text-slate-600">Files</span>
                            <span class="font-medium text-slate-800"
                                >{printJob?.attachments?.length ||
                                    files?.length ||
                                    0} file(s)</span
                            >
                        </div>
                        <div class="flex justify-between">
                            <span class="text-slate-600">Total Pages</span>
                            <span class="font-medium text-slate-800"
                                >{printJob?.total_pages || 0}</span
                            >
                        </div>
                        <div class="flex justify-between">
                            <span class="text-slate-600">Copies</span>
                            <span class="font-medium text-slate-800"
                                >{printJob?.total_copies || 0}</span
                            >
                        </div>
                        <div class="flex justify-between">
                            <span class="text-slate-600">Print Type</span>
                            <span class="font-medium text-slate-800"
                                >{printJob?.is_color
                                    ? 'Color'
                                    : 'Black & White'}</span
                            >
                        </div>
                        <!-- <div class="flex justify-between">
                            <span class="text-slate-600">Double Sided</span>
                            <span class="font-medium text-slate-800"
                                >{printJob?.is_double_sided
                                    ? 'Yes'
                                    : 'No'}</span
                            >
                        </div> -->

                        <div class="my-3 border-t border-slate-200"></div>

                        <div
                            class="flex justify-between text-lg font-bold text-slate-800"
                        >
                            <span>Total</span>
                            <span class="text-violet-600">₹{total}</span>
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

                    <!-- GPay Button -->
                    <!-- <button
                        onclick={() => processPayment('gpay')}
                        disabled={isProcessingPayment}
                        class="btn btn-lg w-full gap-3 border-2 border-slate-200 bg-white text-slate-800 hover:border-violet-300 hover:bg-violet-50"
                    >
                        {#if isProcessingPayment}
                            <Loader2 class="h-5 w-5 animate-spin" />
                        {:else}
                            <svg
                                class="h-6 w-6"
                                viewBox="0 0 24 24"
                                fill="none"
                                xmlns="http://www.w3.org/2000/svg"
                            >
                                <path
                                    d="M22.56 12.25c0-.78-.07-1.53-.2-2.25H12v4.26h5.92c-.26 1.37-1.04 2.53-2.21 3.31v2.77h3.57c2.08-1.92 3.28-4.74 3.28-8.09z"
                                    fill="#4285F4"
                                />
                                <path
                                    d="M12 23c2.97 0 5.46-.98 7.28-2.66l-3.57-2.77c-.98.66-2.23 1.06-3.71 1.06-2.86 0-5.29-1.93-6.16-4.53H2.18v2.84C3.99 20.53 7.7 23 12 23z"
                                    fill="#34A853"
                                />
                                <path
                                    d="M5.84 14.09c-.22-.66-.35-1.36-.35-2.09s.13-1.43.35-2.09V7.07H2.18C1.43 8.55 1 10.22 1 12s.43 3.45 1.18 4.93l2.85-2.22.81-.62z"
                                    fill="#FBBC05"
                                />
                                <path
                                    d="M12 5.38c1.62 0 3.06.56 4.21 1.64l3.15-3.15C17.45 2.09 14.97 1 12 1 7.7 1 3.99 3.47 2.18 7.07l3.66 2.84c.87-2.6 3.3-4.53 6.16-4.53z"
                                    fill="#EA4335"
                                />
                            </svg>
                            Pay with Google Pay
                        {/if}
                    </button> -->

                    <!-- UPI / Phone Pay -->
                    <!-- <button
                        onclick={() => processPayment('gpay')}
                        disabled={isProcessingPayment}
                        class="btn btn-lg w-full gap-3 border-2 border-slate-200 bg-white text-slate-800 hover:border-violet-300 hover:bg-violet-50"
                    >
                        <Smartphone class="h-5 w-5 text-violet-600" />
                        Pay with UPI
                    </button> -->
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
                    <a
                        href={'javascript:void(0);'}
                        class="btn btn-lg w-full shadow-lg bg-red-700 text-white my-2"
                        onclick={() => deleteThisJobFile()}
                    >
                        Yes, delete it.
                    </a>
                </div>

                <!--  -->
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

    <!-- Color Selection Bottom Sheet -->
    {#if showColorSheet}
        <div class="fixed inset-0 z-50">
            <!-- Backdrop -->
            <button
                class="absolute inset-0 bg-black/50 backdrop-blur-sm transition-opacity"
                onclick={() => (showColorSheet = false)}
                aria-label="Close"
            ></button>

            <!-- Sheet -->
            <div
                class="absolute inset-x-0 bottom-0 animate-slide-up rounded-t-3xl bg-white p-6 shadow-2xl"
            >
                <!-- Handle -->
                <div
                    class="mx-auto mb-4 h-1 w-12 rounded-full bg-slate-300"
                ></div>

                <!-- Header -->
                <div class="mb-6 flex items-center justify-between">
                    <h3 class="text-xl font-bold text-slate-800">
                        Print Color
                    </h3>
                    <button
                        onclick={() => (showColorSheet = false)}
                        class="btn btn-circle btn-ghost btn-sm"
                    >
                        <X class="h-5 w-5" />
                    </button>
                </div>

                <!-- Options -->
                <div class="space-y-3">
                    <!-- Black & White Option -->
                    <button
                        onclick={() => {
                            isColor = false;
                            showColorSheet = false;
                        }}
                        class="flex w-full items-center gap-4 rounded-2xl border-2 p-4 transition-all {!isColor
                            ? 'border-violet-500 bg-violet-50'
                            : 'border-slate-200 bg-white hover:border-slate-300'}"
                    >
                        <div
                            class="flex h-14 w-14 items-center justify-center rounded-xl bg-slate-200"
                        >
                            <FileStack class="h-7 w-7 text-slate-600" />
                        </div>
                        <div class="flex-1 text-left">
                            <p class="text-lg font-semibold text-slate-800">
                                Black & White
                            </p>
                            <!-- <p class="text-sm text-slate-500">₹5 per page</p> -->
                        </div>
                        {#if !isColor}
                            <div
                                class="flex h-8 w-8 items-center justify-center rounded-full bg-violet-500"
                            >
                                <Check class="h-5 w-5 text-white" />
                            </div>
                        {/if}
                    </button>

                    <!-- Color Option -->
                    <button
                        onclick={() => {
                            isColor = true;
                            showColorSheet = false;
                        }}
                        class="flex w-full items-center gap-4 rounded-2xl border-2 p-4 transition-all {isColor
                            ? 'border-violet-500 bg-violet-50'
                            : 'border-slate-200 bg-white hover:border-slate-300'}"
                    >
                        <div
                            class="flex h-14 w-14 items-center justify-center rounded-xl bg-gradient-to-br from-orange-400 to-pink-500"
                        >
                            <Palette class="h-7 w-7 text-white" />
                        </div>
                        <div class="flex-1 text-left">
                            <p class="text-lg font-semibold text-slate-800">
                                Full Color
                            </p>
                            <!-- <p class="text-sm text-slate-500">₹15 per page</p> -->
                        </div>
                        {#if isColor}
                            <div
                                class="flex h-8 w-8 items-center justify-center rounded-full bg-violet-500"
                            >
                                <Check class="h-5 w-5 text-white" />
                            </div>
                        {/if}
                    </button>
                </div>
            </div>
        </div>
    {/if}

    <!-- Double-sided pricing and selection are temporarily disabled. -->

    {#if false && currentStep === 'upload' && cachedPrintJobs.length > 0}
        <div class="fixed inset-x-0 bottom-0 z-40 px-4 pb-4">
            <button
                type="button"
                class="mx-auto flex w-full max-w-lg items-center justify-between rounded-2xl bg-slate-900 px-5 py-4 text-left text-white shadow-2xl"
                onclick={() => (showCachedJobs = true)}
            >
                <span>
                    <span class="block text-sm font-semibold">
                        {cachedPrintJobs.length} saved print job{cachedPrintJobs.length ===
                        1
                            ? ''
                            : 's'}
                    </span>
                    <span class="mt-1 block text-xs text-slate-300">
                        View jobs saved on this device
                    </span>
                </span>
                <ChevronRight class="h-5 w-5" />
            </button>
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
