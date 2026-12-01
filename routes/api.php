<?php

use App\Http\Controllers\DashboardController;
use App\Http\Controllers\PrintController;
use App\Http\Controllers\PrintJobListController;
use App\Http\Controllers\ShopListController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes for Mobile and Desktop Clients
|--------------------------------------------------------------------------
|
| These routes provide stateless JSON endpoints for external clients,
| automated print agents, desktop printer spoolers, and mobile apps.
|
*/

Route::prefix('v1')->group(function () {
    // Shop Operations
    Route::get('shops', [ShopListController::class, 'apiIndex'])->name('api.shops.index');
    Route::post('shops', [ShopListController::class, 'apiStore'])->name('api.shops.store');
    Route::put('shops/{id}/pricing', [ShopListController::class, 'apiUpdatePricing'])->name('api.shops.pricing.update');
    Route::post('shops/{id}/pricing', [ShopListController::class, 'apiUpdatePricing']);

    // Print Job Lifecycle
    Route::post('print/upload', [PrintController::class, 'upload'])->name('api.print.upload');
    Route::post('print/pay', [PrintController::class, 'processPayment'])->name('api.print.pay');
    Route::post('print/verify-otp', [PrintController::class, 'verifyOtp'])->name('api.print.verify-otp');
    Route::post('print/lookup', [PrintController::class, 'lookup'])->name('api.print.lookup');
    Route::get('print/status/{doc_no}', [PrintController::class, 'lookup'])->name('api.print.status');
    Route::post('print/complete', [PrintController::class, 'complete'])->name('api.print.complete');
    Route::post('print/delete', [PrintController::class, 'deletePrintJobByDocNo'])->name('api.print.delete');

    // Desktop App Counter Management
    Route::get('print-jobs', [PrintJobListController::class, 'apiIndex'])->name('api.print-jobs');
    Route::get('stats', [DashboardController::class, 'apiStats'])->name('api.stats');
    Route::get('shops', [ShopListController::class, 'apiIndex'])->name('api.shops');
    Route::post('shops', [ShopListController::class, 'apiStore'])->name('api.shops.store');
});
