<?php

use App\Http\Controllers\Admin\ApplicationSettingsController;
use App\Http\Controllers\Admin\AuditLogController;
use App\Http\Controllers\Finance\CommissionController;
use App\Http\Controllers\Finance\ProfitController;
use App\Http\Controllers\Inventory\GoodsIssueController;
use App\Http\Controllers\Inventory\InventoryController;
use App\Http\Controllers\Inventory\WarehouseDocumentController;
use App\Http\Controllers\Purchasing\SupplierPurchaseOrderController;
use Illuminate\Support\Facades\Route;

Route::prefix('supplier-pos')->name('supplier-pos.')->middleware('permission:supplier_pos.read')->group(function () {
    Route::get('/', [SupplierPurchaseOrderController::class, 'index'])->name('index');
    Route::get('/create', [SupplierPurchaseOrderController::class, 'form'])->middleware('permission:supplier_pos.create')->name('create');
    Route::get('/{id}/edit', [SupplierPurchaseOrderController::class, 'form'])->whereNumber('id')->middleware('permission:supplier_pos.update')->name('edit');
    Route::post('/', [SupplierPurchaseOrderController::class, 'save'])->middleware('permission:supplier_pos.create')->name('store');
    Route::get('/{id}', [SupplierPurchaseOrderController::class, 'show'])->whereNumber('id')->name('show');
    Route::get('/{id}/print', [SupplierPurchaseOrderController::class, 'print'])->whereNumber('id')->name('print');
    Route::put('/{id}', [SupplierPurchaseOrderController::class, 'save'])->whereNumber('id')->middleware('permission:supplier_pos.update')->name('draft.update');
    Route::patch('/{id}', [SupplierPurchaseOrderController::class, 'update'])->whereNumber('id')->middleware('permission:supplier_pos.update')->name('update');
});
Route::middleware('permission:inventory.read')->group(function () {
    Route::get('/goods-receipts', [WarehouseDocumentController::class, 'receipts'])->name('goods-receipts.index');
    Route::get('/goods-receipts/create', [WarehouseDocumentController::class, 'receiptForm'])->middleware(['permission:inventory.create', 'permission:inventory.post'])->name('goods-receipts.create');
    Route::get('/goods-receipts/{id}', [WarehouseDocumentController::class, 'showReceipt'])->whereNumber('id')->name('goods-receipts.show');
    Route::get('/goods-receipts/{id}/print', [WarehouseDocumentController::class, 'showReceipt'])->whereNumber('id')->name('goods-receipts.print');
    Route::get('/goods-receipts/{id}/delivery-notes', [WarehouseDocumentController::class, 'receiptDeliveries'])->whereNumber('id')->middleware('can:view-delivery-notes')->name('goods-receipts.delivery-notes');
    Route::get('/goods-receipts/{id}/serials', [WarehouseDocumentController::class, 'serialForm'])->whereNumber('id')->middleware('permission:inventory.post')->name('goods-receipts.serials.edit');
    Route::post('/goods-receipts/order', [WarehouseDocumentController::class, 'receiveOrder'])->middleware(['permission:inventory.post', 'permission:inventory.create'])->name('goods-receipts.order.store');
    Route::post('/goods-receipts', [WarehouseDocumentController::class, 'receive'])->name('goods-receipts.store');
    Route::post('/goods-receipts/{id}/serials', [WarehouseDocumentController::class, 'register'])->whereNumber('id')->middleware('permission:inventory.post')->name('goods-receipts.serials');
});
Route::middleware('can:view-delivery-notes')->group(function () {
    Route::get('/delivery-notes/create', InventoryController::class)
        ->middleware(['permission:inventory.read', 'permission:inventory.update', 'permission:inventory.post'])->name('delivery-notes.create');
    Route::post('/delivery-notes', [GoodsIssueController::class, 'store'])
        ->middleware(['permission:inventory.read', 'permission:inventory.update', 'permission:inventory.post'])->name('delivery-notes.store');
    Route::get('/delivery-notes', [WarehouseDocumentController::class, 'deliveries'])->name('delivery-notes.index');
    Route::get('/delivery-notes/{id}/print', [WarehouseDocumentController::class, 'delivery'])->whereNumber('id')->name('delivery-notes.print');
    Route::get('/delivery-notes/{id}', [WarehouseDocumentController::class, 'delivery'])->whereNumber('id')->name('delivery-notes.show');
});
Route::get('/profit', ProfitController::class)->middleware('permission:profit.read')->name('profit.index');
Route::get('/commissions', [CommissionController::class, 'index'])->middleware('permission:commissions.read')->name('commissions.index');
Route::get('/commissions/create', [CommissionController::class, 'form'])->middleware(['permission:commissions.read', 'permission:commissions.create'])->name('commissions.create');
Route::get('/commissions/{id}/edit', [CommissionController::class, 'form'])->whereNumber('id')->middleware(['permission:commissions.read', 'permission:commissions.update'])->name('commissions.edit');
Route::post('/commissions', [CommissionController::class, 'save'])->middleware('permission:commissions.create')->name('commissions.store');
Route::put('/commissions/{id}', [CommissionController::class, 'save'])->whereNumber('id')->middleware('permission:commissions.update')->name('commissions.update');
Route::patch('/commissions/{id}', [CommissionController::class, 'toggle'])->whereNumber('id')->middleware('permission:commissions.update')->name('commissions.toggle');
Route::get('/admin/audit-logs', AuditLogController::class)->middleware('permission:audit.read')->name('admin.audit-logs.index');
Route::get('/app-settings', [ApplicationSettingsController::class, 'index'])->middleware('permission:dashboard.read')->name('app-settings.index');
Route::put('/app-settings', [ApplicationSettingsController::class, 'update'])->middleware('can:manage-tax-settings')->name('app-settings.update');
