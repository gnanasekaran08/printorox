<script lang="ts">
    import { QrCode, Trash2, Edit, IndianRupee, Store, Printer, Palette, Copy } from 'lucide-svelte';
    import AppHead from '@/components/AppHead.svelte';
    import Pagination from '@/components/Pagination.svelte';
    import AppLayout from '@/layouts/AppLayout.svelte';
    import { dashboard } from '@/routes';
    import type { BreadcrumbItem } from '@/types';
    import ShowQRModal from './Modals/ShowQRModal.svelte';
    import ShopHandler from './ShopHandler.svelte';
    import ConfigurePricingModal from './Modals/ConfigurePricingModal.svelte';
    import { useForm } from '@inertiajs/svelte';

    let { shops } = $props();
    let selectedShop = $state<any>(null);
    let showCreateShopModal = $state(false);
    let targetView = $state('');

    const breadcrumbs: BreadcrumbItem[] = [
        {
            title: 'Dashboard',
            href: dashboard().url,
        },
        {
            title: 'Shops',
            href: '/shops',
        },
    ];

    let deleteForm = useForm({
        shop_id: null,
    });

    const showQRCode = (shop: any) => {
        selectedShop = shop;
        targetView = 'showQRCode';
    };

    const configurePricing = (shop: any) => {
        selectedShop = shop;
        targetView = 'configure-pricing';
    };

    const openCreateShopModal = (): void => {
        selectedShop = null;
        showCreateShopModal = true;
        targetView = 'shop-handler';
    };

    const closeCreateShopModal = (): void => {
        showCreateShopModal = false;
        selectedShop = null;
        targetView = '';
    };

    const editShop = (shop: any) => {
        selectedShop = shop;
        showCreateShopModal = true;
        targetView = 'shop-handler';
    };

    const deleteShop = (shop: any) => {
        if (
            !confirm(`Are you sure you want to delete the shop "${shop.name}"?`)
        ) {
            return;
        }
        $deleteForm.shop_id = shop.id;

        $deleteForm.delete('/shops/' + shop.id);
    };
</script>

{#snippet headerActions()}
    <button
        type="button"
        class="btn btn-sm btn-primary gap-2 shadow-xs"
        onclick={openCreateShopModal}
    >
        <span class="hidden sm:inline">Add New Shop</span>
        <span class="sm:hidden">Add</span>
    </button>
{/snippet}

<AppHead title="Shops & Pricing List" />

<AppLayout {breadcrumbs} {headerActions}>
    <div class="flex-1 space-y-6 p-4 sm:p-6 lg:p-8">
        <!-- Header -->
        <div class="flex flex-col gap-1 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-slate-900">
                    Shops & Printout Pricing
                </h1>
                <p class="text-sm text-slate-500">
                    Manage your print shop network and configure custom per-page printout rates for each shop.
                </p>
            </div>
        </div>

        <!-- Shops Table Card -->
        <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-xs">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="border-b border-slate-200 bg-slate-50/75 text-xs font-semibold text-slate-600">
                        <tr>
                            <th class="py-3.5 pl-6 pr-3 font-medium">#</th>
                            <th class="px-3 py-3.5 font-medium">Shop Name</th>
                            <th class="px-3 py-3.5 font-medium">Printout Cost Rates (Per Page)</th>
                            <th class="px-3 py-3.5 font-medium text-center">Today Prints</th>
                            <th class="py-3.5 pl-3 pr-6 text-right font-medium">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-slate-700">
                        {#if !shops?.data || shops.data.length === 0}
                            <tr>
                                <td colspan="5" class="py-10 text-center text-sm text-slate-500">
                                    No shops registered yet. Click "Add New Shop" to get started.
                                </td>
                            </tr>
                        {/if}

                        {#each shops?.data || [] as shop, index (shop.id)}
                            <tr class="transition hover:bg-slate-50/70">
                                <td class="py-3.5 pl-6 pr-3 font-medium text-slate-400">
                                    {index + 1}
                                </td>

                                <!-- Shop Name & Status -->
                                <td class="px-3 py-3.5">
                                    <div class="flex items-center gap-2.5">
                                        <div class="flex h-8 w-8 items-center justify-center rounded-lg bg-violet-100 text-violet-600">
                                            <Store class="h-4 w-4" />
                                        </div>
                                        <div>
                                            <div class="font-semibold text-slate-900">
                                                {shop.name}
                                            </div>
                                            <div class="font-mono text-[11px] text-slate-400">
                                                ID: {shop.uuid?.substring(0, 8)}...
                                            </div>
                                        </div>
                                    </div>
                                </td>

                                <!-- Printout Cost Rates Configuration -->
                                <td class="px-3 py-3.5">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <!-- Normal / B&W Price Badge -->
                                        <span class="inline-flex items-center gap-1 rounded-md bg-slate-100 px-2 py-1 text-xs font-medium text-slate-700">
                                            <Printer class="h-3.5 w-3.5 text-slate-500" />
                                            <span>₹{Number(shop.normal_print_price ?? 0).toFixed(2)}</span>
                                            <span class="text-[10px] text-slate-400 font-normal">B&W</span>
                                        </span>

                                        <!-- Color Price Badge -->
                                        <span class="inline-flex items-center gap-1 rounded-md bg-orange-50 px-2 py-1 text-xs font-semibold text-orange-700 border border-orange-100">
                                            <Palette class="h-3.5 w-3.5 text-orange-500" />
                                            <span>₹{Number(shop.color_print_price ?? 0).toFixed(2)}</span>
                                            <span class="text-[10px] text-orange-500/80 font-normal">Color</span>
                                        </span>

                                        <!-- Double-Sided Price Badge -->
                                        <span class="inline-flex items-center gap-1 rounded-md bg-teal-50 px-2 py-1 text-xs font-medium text-teal-800 border border-teal-100">
                                            <Copy class="h-3.5 w-3.5 text-teal-600" />
                                            <span>₹{Number(shop.double_sided_print_price ?? 0).toFixed(2)}</span>
                                            <span class="text-[10px] text-teal-600/80 font-normal">Duplex</span>
                                        </span>

                                        <!-- Quick Configure Pricing Button -->
                                        <button
                                            type="button"
                                            onclick={() => configurePricing(shop)}
                                            class="inline-flex items-center gap-1 rounded-md border border-violet-200 bg-violet-50 px-2 py-0.5 text-[11px] font-semibold text-violet-700 hover:bg-violet-600 hover:text-white transition"
                                            title="Configure printout cost for this shop"
                                        >
                                            <IndianRupee class="h-3 w-3" />
                                            <span>Edit Rates</span>
                                        </button>
                                    </div>
                                </td>

                                <!-- Today Stats -->
                                <td class="px-3 py-3.5 text-center">
                                    <span class="inline-flex items-center rounded-full bg-blue-50 px-2.5 py-0.5 text-xs font-bold text-blue-700">
                                        {shop.today_print_jobs_count ?? 0} jobs
                                    </span>
                                </td>

                                <!-- Actions -->
                                <td class="py-3.5 pl-3 pr-6 text-right">
                                    <div class="flex items-center justify-end gap-1.5">
                                        <!-- Configure Printout Cost Modal -->
                                        <button
                                            type="button"
                                            onclick={() => configurePricing(shop)}
                                            class="btn btn-square btn-ghost btn-xs text-emerald-700 hover:bg-emerald-50"
                                            title="Configure Printout Cost"
                                        >
                                            <IndianRupee size={16} />
                                        </button>

                                        <!-- View Print QR Code -->
                                        <button
                                            type="button"
                                            onclick={() => showQRCode(shop)}
                                            class="btn btn-square btn-ghost btn-xs text-slate-600 hover:bg-slate-100"
                                            title="View Print QR Code"
                                        >
                                            <QrCode size={16} />
                                        </button>

                                        <!-- Edit Shop -->
                                        <button
                                            type="button"
                                            onclick={() => editShop(shop)}
                                            class="btn btn-square btn-ghost btn-xs text-blue-700 hover:bg-blue-50"
                                            title="Edit Shop Details"
                                        >
                                            <Edit size={16} />
                                        </button>

                                        <!-- Delete Shop -->
                                        <button
                                            type="button"
                                            onclick={() => deleteShop(shop)}
                                            class="btn btn-square btn-ghost btn-xs text-red-700 hover:bg-red-50"
                                            title="Delete Shop"
                                        >
                                            <Trash2 size={16} />
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        {/each}
                    </tbody>
                </table>
            </div>

            {#if shops?.last_page > 1}
                <div class="flex items-center justify-between border-t border-slate-200 bg-slate-50/50 px-6 py-3">
                    <p class="text-xs text-slate-500">
                        Showing <span class="font-semibold">{shops?.from || 0}</span> to <span class="font-semibold">{shops?.to || 0}</span> of <span class="font-semibold">{shops?.total || 0}</span> shops
                    </p>
                    <Pagination
                        links={shops?.links || []}
                        total={shops?.total || 0}
                    />
                </div>
            {/if}
        </div>
    </div>
</AppLayout>

<!-- QR Code Modal -->
{#if selectedShop && 'showQRCode' === targetView}
    <ShowQRModal shop={selectedShop} onClose={() => (selectedShop = null)} />
{/if}

<!-- Configure Pricing Modal -->
{#if selectedShop && 'configure-pricing' === targetView}
    <ConfigurePricingModal shop={selectedShop} onClose={() => { selectedShop = null; targetView = ''; }} />
{/if}

<!-- Create / Edit Shop Modal -->
{#if showCreateShopModal && 'shop-handler' === targetView}
    <ShopHandler shop={selectedShop} onClose={closeCreateShopModal} />
{/if}
