<?php

/*
|--------------------------------------------------------------------------
| Domain aplikasi
|--------------------------------------------------------------------------
| routes/web.php membaca nilai ini lewat config(), bukan env(). Pemanggilan
| env() di luar folder config akan bernilai null setelah `php artisan
| config:cache`, sehingga routing per-domain rusak di production.
*/
return [
    // Website company profile (publik, tanpa login).
    'public_url' => env('APP_PUBLIC_URL', 'http://meditech.local'),

    // Aplikasi internal / dashboard & CMS (wajib login).
    'internal_url' => env('APP_INTERNAL_URL', 'http://app.meditech.local'),
];
