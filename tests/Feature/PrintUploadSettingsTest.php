<?php

use App\Models\Attachment;
use App\Models\PrintJob;
use App\Models\Shop;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

test('guests can upload files with individual per-file settings', function () {
    Storage::fake('public');

    $shop = Shop::factory()->create([
        'normal_print_price' => 5.00,
        'color_print_price' => 15.00,
    ]);

    // 1000 KB PDF approximates 10 pages in estimatePages
    $file1 = UploadedFile::fake()->create('doc1.pdf', 1000, 'application/pdf');
    $file2 = UploadedFile::fake()->create('doc2.pdf', 1000, 'application/pdf');
    $file3 = UploadedFile::fake()->image('photo.png');

    $settings = [
        [
            'no_of_copies' => 2,
            'is_color_print' => false,
            'printed_pages' => 'all',
            'specific_pages' => '',
        ],
        [
            'no_of_copies' => 1,
            'is_color_print' => true,
            'printed_pages' => 'odd',
            'specific_pages' => '',
        ],
        [
            'no_of_copies' => 3,
            'is_color_print' => true,
            'printed_pages' => 'all',
            'specific_pages' => '',
        ],
    ];

    $response = $this->post(route('print.upload'), [
        'files' => [$file1, $file2, $file3],
        'shop_uuid' => $shop->uuid,
        'settings' => json_encode($settings),
    ]);

    $response->assertOk();
    $response->assertJson(['success' => true]);

    $printJob = PrintJob::first();
    expect($printJob)->not->toBeNull();
    expect($printJob->is_color)->toBeTrue();
    expect($printJob->total_copies)->toBe(6); // 2 + 1 + 3

    $attachments = Attachment::where('print_job_id', $printJob->id)->get();
    expect($attachments)->toHaveCount(3);

    // File 1: 10 pages * 2 copies * 5 Rs = 100
    expect($attachments[0]->no_of_copies)->toBe(2);
    expect($attachments[0]->is_color_print)->toBeFalse();
    expect($attachments[0]->printed_pages)->toBe('all');
    expect($attachments[0]->total_pages)->toBe(10);
    expect((float) $attachments[0]->total_cost)->toBe(100.00);

    // File 2: 10 pages -> odd is 5 pages * 1 copy * 15 Rs = 75
    expect($attachments[1]->no_of_copies)->toBe(1);
    expect($attachments[1]->is_color_print)->toBeTrue();
    expect($attachments[1]->printed_pages)->toBe('odd');
    expect($attachments[1]->total_pages)->toBe(5);
    expect((float) $attachments[1]->total_cost)->toBe(75.00);

    // File 3: image is 1 page * 3 copies * 15 Rs = 45
    expect($attachments[2]->no_of_copies)->toBe(3);
    expect($attachments[2]->is_color_print)->toBeTrue();
    expect($attachments[2]->printed_pages)->toBe('all');
    expect($attachments[2]->total_pages)->toBe(1);
    expect((float) $attachments[2]->total_cost)->toBe(45.00);

    expect((float) $printJob->total_cost)->toBe(220.00);
});

test('guests can upload files with even and specific page selection', function () {
    Storage::fake('public');

    $shop = Shop::factory()->create([
        'normal_print_price' => 5.00,
        'color_print_price' => 10.00,
    ]);

    // 1000 KB PDF approx 10 pages
    $file1 = UploadedFile::fake()->create('doc_even.pdf', 1000, 'application/pdf');
    $file2 = UploadedFile::fake()->create('doc_specific.pdf', 1000, 'application/pdf');

    $settings = [
        [
            'no_of_copies' => 1,
            'is_color_print' => false,
            'printed_pages' => 'even',
            'specific_pages' => '',
        ],
        [
            'no_of_copies' => 2,
            'is_color_print' => true,
            'printed_pages' => 'specific',
            'specific_pages' => '1-3, 5', // 4 pages
        ],
    ];

    $response = $this->post(route('print.upload'), [
        'files' => [$file1, $file2],
        'shop_uuid' => $shop->uuid,
        'settings' => $settings, // test array format directly
    ]);

    $response->assertOk();
    $printJob = PrintJob::latest()->first();

    $attachments = Attachment::where('print_job_id', $printJob->id)->get();
    expect($attachments)->toHaveCount(2);

    // Even pages of 10 is 5 pages
    expect($attachments[0]->printed_pages)->toBe('even');
    expect($attachments[0]->total_pages)->toBe(5);

    // Specific pages '1-3, 5' is 4 pages
    expect($attachments[1]->printed_pages)->toBe('specific');
    expect($attachments[1]->specific_pages)->toBe('1-3, 5');
    expect($attachments[1]->total_pages)->toBe(4);
    // 4 pages * 2 copies * 10 Rs = 80 Rs
    expect((float) $attachments[1]->total_cost)->toBe(80.00);
});

test('verifying OTP returns per-file settings for shop owner', function () {
    $shop = Shop::factory()->create();

    $printJob = PrintJob::factory()->create([
        'shop_id' => $shop->id,
        'otp' => 1234,
        'otp_expires_at' => now()->addHour(),
        'status' => 'paid',
    ]);

    Attachment::factory()->create([
        'print_job_id' => $printJob->id,
        'filename' => 'test.pdf',
        'no_of_copies' => 3,
        'is_color_print' => true,
        'printed_pages' => 'odd',
        'specific_pages' => null,
        'total_pages' => 5,
        'total_cost' => 75.00,
    ]);

    $response = $this->postJson(route('print.verify-otp'), [
        'print_job_uuid' => $printJob->job_uuid,
        'otp' => '1234',
    ]);

    $response->assertOk();
    $response->assertJson([
        'status' => 'success',
        'data' => [
            'print_job_uuid' => $printJob->job_uuid,
            'files' => [
                [
                    'filename' => 'test.pdf',
                    'no_of_copies' => 3,
                    'is_color_print' => true,
                    'printed_pages' => 'odd',
                    'total_pages' => 5,
                ],
            ],
        ],
    ]);
});

test('desktop clients can verify OTP using doc_no and complete print job', function () {
    $shop = Shop::factory()->create();

    $printJob = PrintJob::factory()->create([
        'shop_id' => $shop->id,
        'doc_no' => 888999,
        'otp' => 4321,
        'otp_expires_at' => now()->addHour(),
        'status' => 'paid',
    ]);

    // Verify OTP using doc_no directly via API
    $response = $this->postJson('/api/v1/print/verify-otp', [
        'doc_no' => 888999,
        'otp' => '4321',
    ]);

    $response->assertOk();
    $response->assertJson([
        'status' => 'success',
        'data' => [
            'doc_no' => 888999,
            'status' => 'verified',
        ],
    ]);

    // Check status via lookup API
    $lookupResponse = $this->getJson('/api/v1/print/status/888999');
    $lookupResponse->assertOk();
    $lookupResponse->assertJson([
        'status' => 'success',
        'data' => [
            'doc_no' => 888999,
            'status' => 'verified',
        ],
    ]);

    // Mark completed by desktop after printing
    $completeResponse = $this->postJson('/api/v1/print/complete', [
        'doc_no' => 888999,
    ]);

    $completeResponse->assertOk();
    expect($printJob->fresh()->status)->toBe('completed');
    expect($printJob->fresh()->completed_at)->not->toBeNull();
});

test('desktop clients can retrieve print jobs, stats and shops via api v1', function () {
    $shop = Shop::factory()->create(['name' => 'City Xerox']);

    $printJob = PrintJob::factory()->create([
        'shop_id' => $shop->id,
        'doc_no' => 777111,
        'status' => 'paid',
        'total_cost' => 45.00,
        'total_pages' => 9,
    ]);

    Attachment::factory()->create([
        'print_job_id' => $printJob->id,
        'filename' => 'contract.pdf',
        'no_of_copies' => 2,
        'is_color_print' => true,
        'printed_pages' => 'all',
        'total_pages' => 9,
        'total_cost' => 45.00,
    ]);

    // Test GET /api/v1/print-jobs
    $jobsResponse = $this->getJson('/api/v1/print-jobs');
    $jobsResponse->assertOk();
    $jobsResponse->assertJson(['status' => 'success']);
    expect($jobsResponse->json('data'))->toBeArray();
    expect(count($jobsResponse->json('data')))->toBeGreaterThanOrEqual(1);

    // Test GET /api/v1/stats
    $statsResponse = $this->getJson('/api/v1/stats');
    $statsResponse->assertOk();
    $statsResponse->assertJson(['status' => 'success']);
    expect($statsResponse->json('data.overall.total_print_jobs'))->toBeGreaterThanOrEqual(1);

    // Test GET /api/v1/shops
    $shopsResponse = $this->getJson('/api/v1/shops');
    $shopsResponse->assertOk();
    $shopsResponse->assertJson(['status' => 'success']);
    expect($shopsResponse->json('data'))->toBeArray();
});
