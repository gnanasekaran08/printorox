<?php

use App\Models\PrintJob;
use App\Models\Shop;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

test('authenticated users can create a shop', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->post(route('shops.store'), [
        'name' => 'Downtown Print Hub',
        'normal_print_price' => 1,
        'color_print_price' => 2,
        'double_sided_print_price' => 3,
    ]);

    $response->assertRedirect(route('shops'));
    $this->assertDatabaseHas('shops', [
        'name' => 'Downtown Print Hub',
        'user_id' => $user->id,
        'created_by' => $user->id,
    ]);

    expect(Shop::query()->where('name', 'Downtown Print Hub')->first()->uuid)->not->toBeEmpty();
});

test('shop creation validates required fields', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->post(route('shops.store'), []);

    $response->assertSessionHasErrors([
        'name',
        'normal_print_price',
        'color_print_price',
        'double_sided_print_price',
    ]);
    $this->assertDatabaseCount('shops', 0);
});

test('authenticated users can update printout cost configuration for a shop via web', function () {
    $user = User::factory()->create();
    $shop = Shop::factory()->create([
        'user_id' => $user->id,
        'normal_print_price' => 1.00,
        'color_print_price' => 2.00,
        'double_sided_print_price' => 1.00,
    ]);

    $response = $this->actingAs($user)->put(route('shops.pricing.update', $shop->id), [
        'normal_print_price' => 3.50,
        'color_print_price' => 12.00,
        'double_sided_print_price' => 2.50,
    ]);

    $response->assertRedirect(route('shops'));
    $shop->refresh();

    expect((float) $shop->normal_print_price)->toBe(3.50);
    expect((float) $shop->color_print_price)->toBe(12.00);
    expect((float) $shop->double_sided_print_price)->toBe(2.50);
});

test('printout cost update validates required and numeric fields', function () {
    $user = User::factory()->create();
    $shop = Shop::factory()->create(['user_id' => $user->id]);

    $response = $this->actingAs($user)->put(route('shops.pricing.update', $shop->id), [
        'normal_print_price' => -1,
        'color_print_price' => 'invalid',
        'double_sided_print_price' => '',
    ]);

    $response->assertSessionHasErrors([
        'normal_print_price',
        'color_print_price',
        'double_sided_print_price',
    ]);
});

test('clients can update printout cost configuration via API', function () {
    $user = User::factory()->create();
    $shop = Shop::factory()->create([
        'user_id' => $user->id,
        'normal_print_price' => 2.00,
        'color_print_price' => 5.00,
        'double_sided_print_price' => 1.50,
    ]);

    $response = $this->actingAs($user)->putJson("/api/v1/shops/{$shop->id}/pricing", [
        'normal_print_price' => 4.00,
        'color_print_price' => 15.00,
        'double_sided_print_price' => 3.00,
    ]);

    $response->assertOk();
    $response->assertJson([
        'status' => 'success',
        'data' => [
            'id' => $shop->id,
            'normal_print_price' => 4.0,
            'color_print_price' => 15.0,
            'double_sided_print_price' => 3.0,
        ],
    ]);

    $shop->refresh();
    expect((float) $shop->normal_print_price)->toBe(4.00);
    expect((float) $shop->color_print_price)->toBe(15.00);
});

test('customer print calculation uses updated shop printout rates', function () {
    Storage::fake('public');

    $shop = Shop::factory()->create([
        'normal_print_price' => 4.00,
        'color_print_price' => 12.00,
        'double_sided_print_price' => 3.00,
    ]);

    // 1000 KB PDF approximates 10 pages
    $file1 = UploadedFile::fake()->create('document.pdf', 1000, 'application/pdf');

    $response = $this->post(route('print.upload'), [
        'files' => [$file1],
        'shop_uuid' => $shop->uuid,
        'settings' => [
            [
                'no_of_copies' => 1,
                'is_color_print' => true,
                'printed_pages' => 'all',
                'specific_pages' => '',
            ],
        ],
    ]);

    $response->assertOk();
    $printJob = PrintJob::latest()->first();
    // 10 pages * 1 copy * 12.00 Rs = 120.00 Rs
    expect((float) $printJob->total_cost)->toBe(120.00);
});
