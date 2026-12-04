<?php

use Illuminate\Support\Facades\Route;

// Nilai domain dibaca dari config/domains.php (aman untuk `config:cache`).
$publicUrl    = rtrim((string) config('domains.public_url'), '/');
$publicHost   = parse_url($publicUrl, PHP_URL_HOST);
$internalHost = parse_url((string) config('domains.internal_url'), PHP_URL_HOST);

// Domain publik - company profile (tanpa autentikasi)
Route::domain($publicHost)->group(function () {
    require __DIR__ . '/public.php';
});

// Subdomain internal - dashboard & operasional (wajib login)
Route::domain($internalHost)->group(function () {
    Route::get('/', function () {
        return redirect('/login');
    });

    require __DIR__ . '/app.php';
    require __DIR__ . '/auth.php';
});

// Cadangan: host lain (mis. localhost) diarahkan ke website publik.
Route::get('/', function () use ($publicUrl) {
    return redirect()->away($publicUrl . '/');
})->name('home.redirect');
