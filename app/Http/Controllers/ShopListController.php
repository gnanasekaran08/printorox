<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreShopRequest;
use App\Models\Shop;
use Exception;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class ShopListController extends Controller
{
    public function index(Request $request)
    {
        try {
            $shops = Shop::query()
                ->when(auth()->user()->type === 'shop', fn ($query) => $query->where('user_id', auth()->id()))
                ->withCount('today_print_jobs')->orderBy('created_at', 'desc')
                ->paginate(10);

            $shops->getCollection()->transform(function ($shop) {
                return [
                    ...$shop->toArray(),
                    'shop_uuid' => $shop->uuid,
                    'created_at' => $shop->created_at->toDateTimeString(),
                    'today_print_jobs_count' => $shop->today_print_jobs_count,
                    'qr_code_url' => route('print', ['shop_uuid' => $shop->uuid]),
                ];
            });

            return inertia('Shops', [
                'shops' => $shops->toArray(),
            ]);
        } catch (Exception $e) {
            return redirect()->back()->withErrors(['error' => 'Failed to load shops. Please try again later. ERROR: '.$e->getMessage()]);
        }
    }

    public function store(StoreShopRequest $request): RedirectResponse
    {
        $userId = $request->user()->id;

        Shop::query()->create([
            'uuid' => (string) Str::uuid(),
            'name' => $request->string('name')->toString(),
            'normal_print_price' => $request->validated('normal_print_price'),
            'color_print_price' => $request->validated('color_print_price'),
            'double_sided_print_price' => $request->validated('double_sided_print_price'),
            'user_id' => $userId,
            'created_by' => $userId,
        ]);

        return to_route('shops')->with('success', 'Shop created successfully.');
    }

    public function update(StoreShopRequest $request, $id): RedirectResponse
    {
        $userId = $request->user()->id;
        $shop = Shop::query()->findOrFail($id);
        $shop->update([
            'name' => $request->string('name')->toString(),
            'normal_print_price' => $request->validated('normal_print_price'),
            'color_print_price' => $request->validated('color_print_price'),
            'double_sided_print_price' => $request->validated('double_sided_print_price'),
            'updated_by' => $userId,
        ]);

        return to_route('shops')->with('success', 'Shop updated successfully.');
    }

    /**
     * Update printout cost configuration for a specific shop.
     */
    public function updatePricing(Request $request, $id): RedirectResponse
    {
        $validated = $request->validate([
            'normal_print_price' => ['required', 'numeric', 'min:0'],
            'color_print_price' => ['required', 'numeric', 'min:0'],
            'double_sided_print_price' => ['required', 'numeric', 'min:0'],
        ]);

        $shop = Shop::query()->findOrFail($id);
        $shop->update([
            'normal_print_price' => $validated['normal_print_price'],
            'color_print_price' => $validated['color_print_price'],
            'double_sided_print_price' => $validated['double_sided_print_price'],
            'updated_by' => auth()->id(),
        ]);

        return to_route('shops')->with('success', 'Printout costs updated successfully for '.$shop->name.'.');
    }

    /**
     * API endpoint to update shop pricing from desktop app.
     */
    public function apiUpdatePricing(Request $request, $id)
    {
        $validated = $request->validate([
            'normal_print_price' => ['required', 'numeric', 'min:0'],
            'color_print_price' => ['required', 'numeric', 'min:0'],
            'double_sided_print_price' => ['required', 'numeric', 'min:0'],
        ]);

        $shop = Shop::query()->findOrFail($id);
        $shop->update([
            'normal_print_price' => $validated['normal_print_price'],
            'color_print_price' => $validated['color_print_price'],
            'double_sided_print_price' => $validated['double_sided_print_price'],
            'updated_by' => auth()->id(),
        ]);

        return response()->json([
            'status' => 'success',
            'message' => 'Printout costs updated successfully.',
            'data' => [
                'id' => $shop->id,
                'name' => $shop->name,
                'normal_print_price' => (float) $shop->normal_print_price,
                'color_print_price' => (float) $shop->color_print_price,
                'double_sided_print_price' => (float) $shop->double_sided_print_price,
            ],
        ]);
    }

    public function destroy($id): RedirectResponse
    {
        try {

            $shop = Shop::query()->findOrFail($id);

            if (! $shop) {
                return redirect()->back()->withErrors(['error' => 'Shop not found.']);
            }

            $doesPrintJobsExists = $shop->print_jobs()->exists();

            if ($doesPrintJobsExists) {
                return redirect()->back()->withErrors(['error' => 'Cannot delete shop with existing print jobs.']);
            }

            $shop->delete();

            return to_route('shops')->with('success', 'Shop deleted successfully.');
        } catch (Exception $e) {
            return redirect()->back()->withErrors(['error' => 'Failed to delete shop. Please try again later. ERROR: '.$e->getMessage()]);
        }
    }

    /**
     * API endpoint to list shops for desktop app and external clients.
     */
    public function apiIndex(Request $request)
    {
        try {
            $shops = Shop::query()->withCount('today_print_jobs')->orderBy('created_at', 'desc')->get()->map(function ($shop) {
                return [
                    'id' => $shop->id,
                    'name' => $shop->name,
                    'code' => substr($shop->uuid, 0, 6),
                    'uuid' => $shop->uuid,
                    'location' => 'Counter Store',
                    'status' => 'Active',
                    'normal_print_price' => (float) $shop->normal_print_price,
                    'color_print_price' => (float) $shop->color_print_price,
                    'double_sided_print_price' => (float) $shop->double_sided_print_price,
                    'today_prints' => $shop->today_print_jobs_count,
                ];
            });

            return response()->json([
                'status' => 'success',
                'data' => $shops,
            ]);
        } catch (Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to fetch shops: '.$e->getMessage(),
            ], 500);
        }
    }

    /**
     * API endpoint to create a shop from desktop app.
     */
    public function apiStore(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'normal_print_price' => 'nullable|numeric|min:0',
            'color_print_price' => 'nullable|numeric|min:0',
            'double_sided_print_price' => 'nullable|numeric|min:0',
        ]);

        try {
            $firstUser = \App\Models\User::first();
            $userId = auth()->id() ?? ($firstUser ? $firstUser->id : 1);

            $shop = Shop::query()->create([
                'uuid' => (string) Str::uuid(),
                'name' => $validated['name'],
                'normal_print_price' => $validated['normal_print_price'] ?? 5.00,
                'color_print_price' => $validated['color_print_price'] ?? 10.00,
                'double_sided_print_price' => $validated['double_sided_print_price'] ?? 8.00,
                'user_id' => $userId,
                'created_by' => $userId,
            ]);

            return response()->json([
                'status' => 'success',
                'data' => [
                    'id' => $shop->id,
                    'name' => $shop->name,
                    'code' => substr($shop->uuid, 0, 6),
                    'uuid' => $shop->uuid,
                    'location' => 'Counter Store',
                    'status' => 'Active',
                    'normal_print_price' => (float) $shop->normal_print_price,
                    'color_print_price' => (float) $shop->color_print_price,
                    'today_prints' => 0,
                ],
            ]);
        } catch (Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to create shop: '.$e->getMessage(),
            ], 500);
        }
    }
}
