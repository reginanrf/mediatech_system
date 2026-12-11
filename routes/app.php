<?php

use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\WorkspaceSearchController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'active'])->group(function () {
    Route::get('/search', WorkspaceSearchController::class)->name('workspace.search');
    Route::get('/dashboard', DashboardController::class)
        ->middleware('permission:dashboard.read')->name('dashboard');
    Route::view('/panduan', 'guide.index')->name('guide.index');

    require __DIR__.'/cms.php';
    require __DIR__.'/admin.php';
    require __DIR__.'/finance.php';
    require __DIR__.'/master-data.php';
    require __DIR__.'/sales.php';
    require __DIR__.'/inventory.php';
    require __DIR__.'/operations.php';
});
