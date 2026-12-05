<?php

use App\Http\Controllers\Sales\CustomerPurchaseOrderController;
use App\Http\Controllers\Sales\InvoiceController;
use App\Http\Controllers\Sales\InvoicePrintController;
use App\Http\Controllers\Sales\QuotationController;
use App\Http\Controllers\Sales\SalesOrderController;
use Illuminate\Support\Facades\Route;

// Quotation routes use the existing database-backed permission middleware.
Route::prefix('quotations')->name('quotations.')->group(function () {
    Route::get('/', [QuotationController::class, 'index'])
        ->middleware('permission:quotations.read')->name('index');

    Route::get('/export/csv', [QuotationController::class, 'exportCsv'])
        ->middleware('permission:quotations.read')->name('export.csv');

    Route::get('/export/pdf', [QuotationController::class, 'exportPdf'])
        ->middleware('permission:quotations.read')->name('export.pdf');

    Route::get('/create', [QuotationController::class, 'create'])
        ->middleware('permission:quotations.create')->name('create');

    Route::post('/', [QuotationController::class, 'store'])
        ->middleware('permission:quotations.create')->name('store');

    Route::get('/trash', [QuotationController::class, 'trash'])
        ->middleware('permission:quotations.read')->name('trash');

    Route::get('/{quotation}/print', [QuotationController::class, 'print'])
        ->middleware('permission:quotations.read')->name('print');

    Route::get('/{quotation}/edit', [QuotationController::class, 'edit'])
        ->middleware('permission:quotations.update')->name('edit');

    Route::put('/{quotation}', [QuotationController::class, 'update'])
        ->middleware('permission:quotations.update')->name('update');

    Route::post('/{quotation}/submit', [QuotationController::class, 'submit'])
        ->middleware('permission:quotations.update')->name('submit');

    Route::post('/{quotation}/decision', [QuotationController::class, 'decide'])
        ->middleware('permission:quotations.approve')->name('decide');

    Route::post('/{quotation}/convert', [QuotationController::class, 'convert'])
        ->middleware('permission:sales_orders.create')->name('convert');

    Route::delete('/{quotation}', [QuotationController::class, 'destroy'])
        ->middleware('permission:quotations.soft_delete')->name('destroy');

    Route::post('/{quotation}/restore', [QuotationController::class, 'restore'])
        ->withTrashed()->middleware('permission:quotations.restore')->name('restore');

    Route::get('/{quotation}', [QuotationController::class, 'show'])
        ->withTrashed()->middleware('permission:quotations.read')->name('show');
});

// Customer PO (prototype v11). Izin memakai permission database yang sama.
Route::prefix('customer-pos')->name('customer-pos.')->group(function () {
    Route::get('/', [CustomerPurchaseOrderController::class, 'index'])
        ->middleware('permission:customer_pos.read')->name('index');
    Route::get('/create', [CustomerPurchaseOrderController::class, 'create'])
        ->middleware('permission:customer_pos.create')->name('create');
    Route::get('/{customerPo}/sales-order/create', [CustomerPurchaseOrderController::class, 'salesOrderForm'])
        ->middleware(['permission:customer_pos.read', 'permission:sales_orders.create'])->name('sales-order.create');
    Route::post('/', [CustomerPurchaseOrderController::class, 'store'])
        ->middleware('permission:customer_pos.create')->name('store');
    Route::get('/{customerPo}', [CustomerPurchaseOrderController::class, 'show'])->whereNumber('customerPo')
        ->middleware('permission:customer_pos.read')->name('show');
    Route::get('/{customerPo}/print', [CustomerPurchaseOrderController::class, 'print'])->whereNumber('customerPo')
        ->middleware('permission:customer_pos.read')->name('print');
    Route::get('/{customerPo}/attachment', [CustomerPurchaseOrderController::class, 'attachment'])
        ->middleware('permission:customer_pos.read')->name('attachment');
    Route::post('/{customerPo}/sales-order', [CustomerPurchaseOrderController::class, 'createSalesOrder'])
        ->middleware('permission:sales_orders.create')->name('create-sales-order');
});

// Sales Order. Dibuat lewat konversi quotation (quotations.convert), bukan lewat rute ini.
// Izin memakai middleware permission database yang sama dengan Quotation.
Route::prefix('sales-orders')->name('sales-orders.')->group(function () {
    Route::get('/', [SalesOrderController::class, 'index'])
        ->middleware('permission:sales_orders.read')->name('index');

    Route::get('/export/csv', [SalesOrderController::class, 'exportCsv'])
        ->middleware('permission:sales_orders.read')->name('export.csv');

    Route::get('/export/pdf', [SalesOrderController::class, 'exportPdf'])
        ->middleware('permission:sales_orders.read')->name('export.pdf');

    Route::get('/{salesOrder}/print', [SalesOrderController::class, 'print'])
        ->middleware('permission:sales_orders.read')->name('print');

    // Pembatalan: sengaja TANPA middleware permission tunggal, karena izin yang berlaku
    // (sales_orders.cancel atau sales_orders.cancel_override) bergantung pada grace period dan
    // diperiksa di backend oleh CancelSalesOrderService melalui SalesOrderPolicy.
    Route::post('/{salesOrder}/cancel', [SalesOrderController::class, 'cancel'])->name('cancel');

    Route::get('/{salesOrder}', [SalesOrderController::class, 'show'])
        ->middleware('permission:sales_orders.read')->name('show');

    // [RELASI MODUL: Warehouse/Delivery Note] tombol "Delivery Note" pada baris SO menuju modul
    // Warehouse (rute belum ada di repo).
});

Route::prefix('invoices')->name('invoices.')->group(function () {
    Route::get('/', [InvoiceController::class, 'index'])
        ->middleware('permission:invoices.read')
        ->name('index');

    Route::get('/create', [InvoiceController::class, 'create'])
        ->middleware('permission:invoices.create')
        ->name('create');

    Route::post('/', [InvoiceController::class, 'store'])
        ->middleware('permission:invoices.create')
        ->name('store');

    Route::get('/{invoice}/print', InvoicePrintController::class)
        ->whereNumber('invoice')
        ->middleware('permission:invoices.read')
        ->name('print');

    Route::get('/export', [InvoiceController::class, 'export'])
        ->middleware(['permission:invoices.read', 'permission:invoices.export'])
        ->name('export');

    Route::get('/{invoice}', [InvoiceController::class, 'show'])
        ->whereNumber('invoice')
        ->middleware('permission:invoices.read')
        ->name('show');
});
