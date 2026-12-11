<?php

namespace App\Support;

use Illuminate\Support\Carbon;

final class PeriodLabel
{
    public static function forMonth(?string $month): string
    {
        if ($month === null || $month === '') {
            return 'Semua periode';
        }

        if ($month === now()->format('Y-m')) {
            return 'Bulan ini';
        }

        return Carbon::createFromFormat('Y-m', $month)->translatedFormat('F Y');
    }
}
