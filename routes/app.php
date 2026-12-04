<?php

use App\Http\Controllers\Admin\DashboardController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'active'])->group(function () {
    Route::get('/dashboard', DashboardController::class)
        ->middleware('permission:dashboard.read')->name('dashboard');

    require __DIR__.'/cms.php';
    require __DIR__.'/admin.php';
    require __DIR__.'/finance.php';
    require __DIR__.'/master-data.php';
    require __DIR__.'/sales.php';
    require __DIR__.'/inventory.php';
    require __DIR__.'/operations.php';
});
