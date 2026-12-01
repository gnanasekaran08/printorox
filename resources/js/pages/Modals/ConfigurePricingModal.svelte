<script lang="ts">
    import { useForm } from '@inertiajs/svelte';
    import { IndianRupee, Printer, Palette, Copy, Sparkles, X, Check } from 'lucide-svelte';
    import InputError from '@/components/InputError.svelte';

    let { shop, onClose } = $props();

    let form = useForm({
        normal_print_price: shop?.normal_print_price ?? 2.0,
        color_print_price: shop?.color_print_price ?? 10.0,
        double_sided_print_price: shop?.double_sided_print_price ?? 1.5,
    });

    $effect(() => {
        $form.normal_print_price = shop?.normal_print_price ?? 2.0;
        $form.color_print_price = shop?.color_print_price ?? 10.0;
        $form.double_sided_print_price = shop?.double_sided_print_price ?? 1.5;
    });

    const bwPrice = $derived(parseFloat($form.normal_print_price?.toString() || '0') || 0);
    const colorPrice = $derived(parseFloat($form.color_print_price?.toString() || '0') || 0);
    const doublePrice = $derived(parseFloat($form.double_sided_print_price?.toString() || '0') || 0);

    function handleSubmit(event: Event) {
        event.preventDefault();
        $form.put(`/shops/${shop.id}/pricing`, {
            onSuccess: () => {
                onClose();
            },
        });
    }
</script>

<div class="modal modal-open">
    <div class="modal-box max-w-lg bg-white p-6 text-slate-800 shadow-2xl">
        <!-- Header -->
        <div class="flex items-start justify-between border-b border-slate-100 pb-4">
            <div class="flex items-center gap-3">
                <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-violet-100 text-violet-600">
                    <IndianRupee class="h-5 w-5" />
                </div>
                <div>
                    <h3 class="text-lg font-bold text-slate-900">
                        Printout Cost Configuration
                    </h3>
                    <p class="text-xs text-slate-500">
                        Configuring custom per-page rates for <span class="font-semibold text-slate-700">{shop?.name}</span>
                    </p>
                </div>
            </div>
            <button
                type="button"
                onclick={onClose}
                class="btn btn-circle btn-ghost btn-sm text-slate-400 hover:text-slate-700"
                aria-label="Close modal"
            >
                <X class="h-4 w-4" />
            </button>
        </div>

        <form class="mt-5 space-y-4" onsubmit={handleSubmit}>
            <!-- 1. Normal / B&W Print Price -->
            <div class="rounded-xl border border-slate-200 bg-slate-50/50 p-4 transition focus-within:border-violet-500 focus-within:bg-white">
                <div class="flex items-center justify-between">
                    <label for="normal-price" class="flex items-center gap-2 text-xs font-semibold text-slate-700">
                        <Printer class="h-4 w-4 text-slate-500" />
                        Black & White Print Price <span class="text-red-500">*</span>
                    </label>
                    <span class="text-[11px] text-slate-400">per page</span>
                </div>
                <div class="relative mt-2 flex items-center">
                    <span class="absolute left-3 text-sm font-semibold text-slate-500">₹</span>
                    <input
                        id="normal-price"
                        name="normal_print_price"
                        type="text"
                        inputmode="decimal"
                        class="input input-sm w-full pl-7 font-bold text-slate-900 focus:outline-none"
                        bind:value={$form.normal_print_price}
                        placeholder="2.00"
                        required
                        oninput={(e: any) => {
                            e.target.value = e.target.value.replace(/[^0-9.]/g, '');
                        }}
                    />
                </div>
                <p class="mt-1.5 text-[11px] text-slate-500">
                    Standard rate charged to customers for printing a single black & white page at this shop.
                </p>
                <InputError message={$form.errors.normal_print_price} />
            </div>

            <!-- 2. Color Print Price -->
            <div class="rounded-xl border border-slate-200 bg-slate-50/50 p-4 transition focus-within:border-violet-500 focus-within:bg-white">
                <div class="flex items-center justify-between">
                    <label for="color-price" class="flex items-center gap-2 text-xs font-semibold text-slate-700">
                        <Palette class="h-4 w-4 text-orange-500" />
                        Full Color Print Price <span class="text-red-500">*</span>
                    </label>
                    <span class="text-[11px] text-slate-400">per page</span>
                </div>
                <div class="relative mt-2 flex items-center">
                    <span class="absolute left-3 text-sm font-semibold text-slate-500">₹</span>
                    <input
                        id="color-price"
                        name="color_print_price"
                        type="text"
                        inputmode="decimal"
                        class="input input-sm w-full pl-7 font-bold text-slate-900 focus:outline-none"
                        bind:value={$form.color_print_price}
                        placeholder="10.00"
                        required
                        oninput={(e: any) => {
                            e.target.value = e.target.value.replace(/[^0-9.]/g, '');
                        }}
                    />
                </div>
                <p class="mt-1.5 text-[11px] text-slate-500">
                    Rate charged per full color page print at this shop.
                </p>
                <InputError message={$form.errors.color_print_price} />
            </div>

            <!-- 3. Double Sided Print Price -->
            <div class="rounded-xl border border-slate-200 bg-slate-50/50 p-4 transition focus-within:border-violet-500 focus-within:bg-white">
                <div class="flex items-center justify-between">
                    <label for="double-price" class="flex items-center gap-2 text-xs font-semibold text-slate-700">
                        <Copy class="h-4 w-4 text-teal-600" />
                        Double-Sided Print Price <span class="text-red-500">*</span>
                    </label>
                    <span class="text-[11px] text-slate-400">per page side</span>
                </div>
                <div class="relative mt-2 flex items-center">
                    <span class="absolute left-3 text-sm font-semibold text-slate-500">₹</span>
                    <input
                        id="double-price"
                        name="double_sided_print_price"
                        type="text"
                        inputmode="decimal"
                        class="input input-sm w-full pl-7 font-bold text-slate-900 focus:outline-none"
                        bind:value={$form.double_sided_print_price}
                        placeholder="1.50"
                        required
                        oninput={(e: any) => {
                            e.target.value = e.target.value.replace(/[^0-9.]/g, '');
                        }}
                    />
                </div>
                <p class="mt-1.5 text-[11px] text-slate-500">
                    Special rate when a customer opts for double-sided duplex printing.
                </p>
                <InputError message={$form.errors.double_sided_print_price} />
            </div>

            <!-- Live Customer Preview Example Box -->
            <div class="rounded-xl border border-violet-100 bg-violet-50/60 p-3.5 text-xs">
                <div class="flex items-center gap-1.5 font-semibold text-violet-900">
                    <Sparkles class="h-3.5 w-3.5 text-violet-600" />
                    Customer Price Preview (10 Pages)
                </div>
                <div class="mt-2 grid grid-cols-2 gap-2 text-slate-700">
                    <div class="rounded-lg bg-white/80 p-2 text-center">
                        <span class="block text-[11px] text-slate-500">10 B&W Pages</span>
                        <span class="text-sm font-bold text-slate-900">₹{(10 * bwPrice).toFixed(2)}</span>
                    </div>
                    <div class="rounded-lg bg-white/80 p-2 text-center">
                        <span class="block text-[11px] text-slate-500">10 Color Pages</span>
                        <span class="text-sm font-bold text-violet-700">₹{(10 * colorPrice).toFixed(2)}</span>
                    </div>
                </div>
            </div>

            <!-- Action Buttons -->
            <div class="flex items-center justify-end gap-2 pt-2 border-t border-slate-100">
                <button type="button" class="btn btn-sm btn-ghost" onclick={onClose}>
                    Cancel
                </button>
                <button
                    type="submit"
                    class="btn btn-sm btn-primary gap-1.5"
                    disabled={$form.processing}
                >
                    {#if $form.processing}
                        Saving...
                    {:else}
                        <Check class="h-4 w-4" />
                        Save Cost Configuration
                    {/if}
                </button>
            </div>
        </form>
    </div>

    <form method="dialog" class="modal-backdrop">
        <button type="button" onclick={onClose}>close</button>
    </form>
</div>
