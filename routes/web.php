<?php

use App\Http\Controllers\AppController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\PrintController;
use App\Http\Controllers\PrintJobListController;
use App\Http\Controllers\ShopListController;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Route;

require __DIR__.'/settings.php';

Route::get('/', [AppController::class, 'index'])->name('home');
Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/shops', [ShopListController::class, 'index'])->name('shops');
    Route::post('/shops', [ShopListController::class, 'store'])->name('shops.store');
    Route::put('/shops/{id}', [ShopListController::class, 'update'])->name('shops.update');
    Route::put('/shops/{id}/pricing', [ShopListController::class, 'updatePricing'])->name('shops.pricing.update');
    Route::delete('/shops/{id}', [ShopListController::class, 'destroy'])->name('shops.destroy');
    Route::get('/print-jobs', [PrintJobListController::class, 'index'])->name('print-jobs');
    Route::post('/print-jobs/{uuid}/delete-files', [PrintJobListController::class, 'removeFiles'])->name('print-jobs.remove-files');
});

// Print Routes
Route::get('scan', [PrintController::class, 'scan'])->name('scan');
Route::get('print/{shop_uuid?}', [PrintController::class, 'print'])->name('print');
Route::post('print/upload', [PrintController::class, 'upload'])->name('print.upload');
Route::post('print/pay', [PrintController::class, 'processPayment'])->name('print.pay');
Route::post('print/verify-otp', [PrintController::class, 'verifyOtp'])->name('print.verify-otp');
Route::post('print/lookup', [PrintController::class, 'lookup'])->name('print.lookup');
Route::get('print/status/{doc_no}', [PrintController::class, 'lookup'])->name('print.status');
Route::post('print/complete', [PrintController::class, 'complete'])->name('print.complete');
Route::post('delete-print-job', [PrintController::class, 'deletePrintJobByDocNo'])->name('print.delete-job-by-docno');

Route::get('cls', function () {
    Artisan::call('cache:clear');
    Artisan::call('config:clear');
    Artisan::call('config:cache');
    Artisan::call('view:clear');
    Artisan::call('optimize:clear');
    $appVersion = app()->version();
    $phpVersion = phpversion();
    echo 'App version: '.$appVersion;
    echo '<br>';
    echo 'PHP version: '.$phpVersion;
    echo '<br>';

    return 'Cache is cleared';
});

Route::get('symlink', function () {
    Artisan::call('storage:link');

    return 'Sym link created';
});

Route::get('migrate-tables', function () {
    Artisan::call('migrate', ['--force' => true]);

    return 'Tables are migrated successfully!';
});
