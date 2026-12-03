<?php

use App\Http\Controllers\Admin\CmsController;
use App\Http\Controllers\Admin\CmsMessageController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'active'])->group(function () {
    Route::view('/dashboard', 'admin.dashboard.index')
        ->middleware('permission:dashboard.read')->name('dashboard');

    // ---------------------------------------------------------------
    // CMS Admin
    // ---------------------------------------------------------------
    Route::get('/cms', [CmsController::class, 'index'])
        ->middleware('permission:cms.read')->name('cms.pages.index');
    Route::get('/cms/pages', [CmsController::class, 'index'])
        ->middleware('permission:cms.read')->name('cms.pages.list');
    Route::get('/cms/preview-draft', [CmsController::class, 'preview'])
        ->middleware('permission:cms.read')->name('cms.pages.preview');
    Route::get('/cms/partners', [CmsController::class, 'partners'])
        ->middleware('permission:cms.read')->name('cms.partners.index');
    Route::get('/cms/media', [CmsController::class, 'media'])
        ->middleware('permission:cms.read')->name('cms.media.index');
    Route::get('/cms/trash', [CmsController::class, 'trash'])
        ->middleware('permission:cms.read')->name('cms.trash.index');

    // Pesan masuk dari formulir "Hubungi kami" pada website.
    Route::get('/cms/messages', [CmsMessageController::class, 'index'])
        ->middleware('permission:cms.read')->name('cms.messages.index');
    Route::patch('/cms/messages/{id}/read', [CmsMessageController::class, 'toggleRead'])
        ->whereNumber('id')
        ->middleware('permission:cms.update')->name('cms.messages.read');
    Route::delete('/cms/messages/{id}', [CmsMessageController::class, 'destroy'])
        ->whereNumber('id')
        ->middleware('permission:cms.update')->name('cms.messages.destroy');

    // Aksi Sampah CMS (cms.update = permission tulis CMS).
    Route::post('/cms/trash/{type}/{id}/restore', [CmsController::class, 'restoreTrash'])
        ->where('type', 'cms_items|cms_partners|cms_media')
        ->whereNumber('id')
        ->middleware('permission:cms.update')
        ->name('cms.trash.restore');

    Route::delete('/cms/trash/{type}/{id}', [CmsController::class, 'forceDeleteTrash'])
        ->where('type', 'cms_items|cms_partners|cms_media')
        ->whereNumber('id')
        ->middleware('permission:cms.update')
        ->name('cms.trash.force-delete');

    // Simpan konten halaman CMS (Simpan draft / Publish)
    Route::put('/cms/{slug}', [CmsController::class, 'update'])
        ->where('slug', '[a-z0-9\-]+')
        ->middleware('permission:cms.update')->name('cms.pages.update');

    // API partner langsung (tidak dipakai UI utama yang memakai alur Draft/Publish,
    // dipertahankan untuk kompatibilitas).
    Route::post('/cms/partners', [CmsController::class, 'storePartner'])
        ->middleware('permission:cms.update')->name('cms.partners.store');
    Route::put('/cms/partners/{id}', [CmsController::class, 'updatePartner'])
        ->whereNumber('id')->middleware('permission:cms.update')->name('cms.partners.update');
    Route::delete('/cms/partners/{id}', [CmsController::class, 'destroyPartner'])
        ->whereNumber('id')->middleware('permission:cms.update')->name('cms.partners.destroy');

    require __DIR__ . '/admin.php';
    require __DIR__ . '/finance.php';
});

// (Route sementara "/cms-test" dihapus: mengarah ke /cms.html yang tidak ada.)
