<script lang="ts">
    import { useForm } from '@inertiajs/svelte';
    import Label from '@/components/ui/label/Label.svelte';
    import InputError from '@/components/InputError.svelte';
    import { Store, IndianRupee, Printer, Palette, Copy } from 'lucide-svelte';

    let { shop, onClose } = $props();

    let form = useForm({
        name: shop?.name ?? '',
        normal_print_price: shop?.normal_print_price ?? 2,
        color_print_price: shop?.color_print_price ?? 10,
        double_sided_print_price: shop?.double_sided_print_price ?? 1.5,
        is_active: shop?.is_active ?? true,
    });

    $effect(() => {
        $form.name = shop?.name ?? '';
        $form.normal_print_price = shop?.normal_print_price ?? 2;
        $form.color_print_price = shop?.color_print_price ?? 10;
        $form.double_sided_print_price = shop?.double_sided_print_price ?? 1.5;
        $form.is_active = shop?.is_active ?? true;
    });
</script>

<div class="modal modal-open">
    <div class="modal-box max-w-lg bg-white p-6 text-slate-800 shadow-2xl">
        <div class="flex items-center gap-3 border-b border-slate-100 pb-4">
            <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-violet-100 text-violet-600">
                <Store class="h-5 w-5" />
            </div>
            <div>
                <h3 class="text-lg font-bold text-slate-900">
                    {shop?.id ? 'Edit Shop & Pricing' : 'Create New Shop'}
                </h3>
                <p class="text-xs text-slate-500">
                    {shop?.id ? 'Update shop details and custom printout rates.' : 'Register a new print shop location with custom rates.'}
                </p>
            </div>
        </div>

        <form
            class="mt-5 space-y-4"
            onsubmit={(event) => {
                event.preventDefault();
                if (shop?.id) {
                    $form.put(`/shops/${shop.id}`, { onSuccess: onClose });
                } else {
                    $form.post('/shops', { onSuccess: onClose });
                }
            }}
        >
            <div class="grid gap-1.5">
                <Label for="shop-name">
                    Shop Name <span class="text-red-500">*</span>
                </Label>
                <input
                    type="text"
                    id="shop-name"
                    name="name"
                    class="input input-sm w-full font-medium"
                    bind:value={$form.name}
                    placeholder="Downtown Print Hub"
                    required
                />
                <InputError message={$form.errors.name} />
            </div>

            <!-- Printout Cost Configuration Section -->
            <div class="rounded-2xl border border-slate-200 bg-slate-50/60 p-4 space-y-3.5">
                <div class="flex items-center gap-1.5 text-xs font-bold text-slate-700">
                    <IndianRupee class="h-3.5 w-3.5 text-violet-600" />
                    Printout Cost Configuration (Per Page)
                </div>

                <!-- B&W Price -->
                <div class="grid gap-1.5">
                    <div class="flex items-center justify-between text-xs">
                        <Label for="normal-print-price" class="flex items-center gap-1 font-semibold text-slate-700">
                            <Printer class="h-3.5 w-3.5 text-slate-500" />
                            Normal / B&W Price (₹) <span class="text-red-500">*</span>
                        </Label>
                        <span class="text-[11px] text-slate-400">per page</span>
                    </div>
                    <div class="relative flex items-center">
                        <span class="absolute left-3 text-xs font-semibold text-slate-400">₹</span>
                        <input
                            id="normal-print-price"
                            name="normal_print_price"
                            type="text"
                            inputmode="decimal"
                            class="input input-sm w-full pl-7 font-bold text-slate-900 bg-white"
                            bind:value={$form.normal_print_price}
                            placeholder="2.00"
                            required
                            oninput={(event: any) => {
                                event.target.value = event.target.value.replace(/[^0-9.]/g, '');
                            }}
                        />
                    </div>
                    <InputError message={$form.errors.normal_print_price} />
                </div>

                <!-- Color Price -->
                <div class="grid gap-1.5">
                    <div class="flex items-center justify-between text-xs">
                        <Label for="color-print-price" class="flex items-center gap-1 font-semibold text-slate-700">
                            <Palette class="h-3.5 w-3.5 text-orange-500" />
                            Full Color Price (₹) <span class="text-red-500">*</span>
                        </Label>
                        <span class="text-[11px] text-slate-400">per page</span>
                    </div>
                    <div class="relative flex items-center">
                        <span class="absolute left-3 text-xs font-semibold text-slate-400">₹</span>
                        <input
                            id="color-print-price"
                            name="color_print_price"
                            type="text"
                            inputmode="decimal"
                            class="input input-sm w-full pl-7 font-bold text-slate-900 bg-white"
                            bind:value={$form.color_print_price}
                            placeholder="10.00"
                            required
                            oninput={(event: any) => {
                                event.target.value = event.target.value.replace(/[^0-9.]/g, '');
                            }}
                        />
                    </div>
                    <InputError message={$form.errors.color_print_price} />
                </div>

                <!-- Double Sided Price -->
                <div class="grid gap-1.5">
                    <div class="flex items-center justify-between text-xs">
                        <Label for="double-sided-print-price" class="flex items-center gap-1 font-semibold text-slate-700">
                            <Copy class="h-3.5 w-3.5 text-teal-600" />
                            Double Sided Price (₹) <span class="text-red-500">*</span>
                        </Label>
                        <span class="text-[11px] text-slate-400">per page side</span>
                    </div>
                    <div class="relative flex items-center">
                        <span class="absolute left-3 text-xs font-semibold text-slate-400">₹</span>
                        <input
                            id="double-sided-print-price"
                            name="double_sided_print_price"
                            type="text"
                            inputmode="decimal"
                            class="input input-sm w-full pl-7 font-bold text-slate-900 bg-white"
                            bind:value={$form.double_sided_print_price}
                            placeholder="1.50"
                            required
                            oninput={(event: any) => {
                                event.target.value = event.target.value.replace(/[^0-9.]/g, '');
                            }}
                        />
                    </div>
                    <InputError message={$form.errors.double_sided_print_price} />
                </div>
            </div>

            <div class="flex justify-end gap-2 pt-2 border-t border-slate-100">
                <button type="button" class="btn btn-sm btn-ghost" onclick={onClose}>
                    Cancel
                </button>
                <button
                    type="submit"
                    class="btn btn-sm btn-primary"
                    disabled={$form.processing}
                >
                    {$form.processing
                        ? shop?.id
                            ? 'Updating...'
                            : 'Creating...'
                        : 'Save Shop'}
                </button>
            </div>
        </form>
    </div>

    <form method="dialog" class="modal-backdrop">
        <button type="button" onclick={onClose}>close</button>
    </form>
</div>
