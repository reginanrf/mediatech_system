<?php

namespace App\Support\Sales;

use Brick\Math\BigDecimal;

final class QuotationFormat
{
    public static function rupiah(string $value): string
    {
        [$whole, $fraction] = explode('.', (string) BigDecimal::of($value)->toScale(2), 2);

        return 'Rp' . preg_replace('/\B(?=(\d{3})+(?!\d))/', '.', $whole) . ',' . $fraction;
    }

    public static function percent(string $value): string
    {
        [$whole, $fraction] = array_pad(explode('.', $value, 2), 2, '');
        $fraction = rtrim($fraction, '0');

        return $whole . ($fraction === '' ? '' : ',' . $fraction) . '%';
    }
}
