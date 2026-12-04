<?php

use App\Http\Controllers\Site\SiteController;
use Illuminate\Support\Facades\Route;

// Website company profile. Seluruh isinya dibaca dari CMS (lihat CmsContentService).
Route::get('/', [SiteController::class, 'home'])->name('home');

// Formulir "Hubungi kami". Dibatasi laju (limiter "contact" di AppServiceProvider).
Route::post('/kontak', [SiteController::class, 'sendMessage'])
    ->middleware('throttle:contact')
    ->name('contact.send');
