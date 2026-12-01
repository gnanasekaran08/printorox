<?php

use App\Models\PrintJob;
use App\Models\Shop;
use App\Models\User;

test('guests are redirected to the login page', function () {
    $response = $this->get(route('dashboard'));
    $response->assertRedirect(route('login'));
});

test('authenticated users can visit the dashboard and see stats', function () {
    $user = User::factory()->create([
        'type' => 'admin',
    ]);
    $shop = Shop::factory()->create();

    PrintJob::factory()->count(2)->create([
        'shop_id' => $shop->id,
        'status' => 'paid',
        'total_cost' => 50.00,
    ]);

    $response = $this->actingAs($user)->get(route('dashboard'));
    $response->assertOk();
    $response->assertInertia(fn ($page) => $page
        ->component('Dashboard')
        ->has('stats')
        ->where('stats.total_jobs', fn ($count) => $count >= 2)
        ->has('recent_jobs')
    );
});
