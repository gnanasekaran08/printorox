<?php

use App\Models\PrintJob;
use App\Models\Shop;
use App\Models\User;
use Illuminate\Support\Facades\Storage;

test('admin can access print jobs summary page with stats and filters', function () {
    $admin = User::factory()->create([
        'email' => 'admin@printorox.com',
        'type' => 'admin',
    ]);

    $shop = Shop::factory()->create();

    PrintJob::factory()->count(3)->create([
        'shop_id' => $shop->id,
        'status' => 'paid',
        'total_cost' => 50.00,
    ]);

    $response = $this->actingAs($admin)->get(route('print-jobs'));

    $response->assertOk();
    $response->assertInertia(fn ($page) => $page
        ->component('PrintJobsList')
        ->has('print_jobs')
        ->has('stats')
        ->where('stats.total_jobs', fn ($count) => $count >= 3)
        ->where('stats.ready_to_print', fn ($count) => $count >= 3)
        ->has('filters')
    );
});

test('can filter print jobs by status and search query', function () {
    $admin = User::factory()->create([
        'type' => 'admin',
    ]);

    $shop = Shop::factory()->create(['name' => 'Alpha Prints']);

    $paidJob = PrintJob::factory()->create([
        'shop_id' => $shop->id,
        'doc_no' => 777888,
        'status' => 'paid',
        'total_cost' => 100.00,
    ]);

    $verifiedJob = PrintJob::factory()->create([
        'shop_id' => $shop->id,
        'doc_no' => 999111,
        'status' => 'verified',
        'total_cost' => 40.00,
    ]);

    // Test search filter
    $searchResponse = $this->actingAs($admin)->get(route('print-jobs', ['search' => '777888']));
    $searchResponse->assertOk();
    $searchResponse->assertInertia(fn ($page) => $page
        ->where('filters.search', '777888')
        ->where('print_jobs.data.0.doc_no', 777888)
    );

    // Test status filter
    $statusResponse = $this->actingAs($admin)->get(route('print-jobs', ['status' => 'verified']));
    $statusResponse->assertOk();
    $statusResponse->assertInertia(fn ($page) => $page
        ->where('filters.status', 'verified')
        ->where('print_jobs.data.0.doc_no', 999111)
    );
});

test('can remove print job files', function () {
    Storage::fake('public');

    $admin = User::factory()->create([
        'type' => 'admin',
    ]);

    $shop = Shop::factory()->create();

    $printJob = PrintJob::factory()->create([
        'shop_id' => $shop->id,
    ]);

    // Create a fake file in the storage directory
    Storage::disk('public')->put('print-jobs/'.$printJob->job_uuid.'/test.pdf', 'fake-content');
    expect(Storage::disk('public')->exists('print-jobs/'.$printJob->job_uuid.'/test.pdf'))->toBeTrue();

    $response = $this->actingAs($admin)->postJson(route('print-jobs.remove-files', $printJob->job_uuid));

    $response->assertOk();
    $response->assertJson([
        'status' => 'success',
        'message' => 'Print job files removed successfully.',
    ]);

    expect(Storage::disk('public')->exists('print-jobs/'.$printJob->job_uuid))->toBeFalse();
    expect($printJob->fresh()->removed_at)->not->toBeNull();
});
