<?php

namespace App\Support\Sales;

final class SalesOrderFormat
{
    /** Kuantitas decimal(18,3) ditampilkan tanpa nol di belakang koma ("10.000" -> "10"). */
    public static function quantity(string $value): string
    {
        if (! str_contains($value, '.')) {
            return $value;
        }

        $trimmed = rtrim(rtrim($value, '0'), '.');

        return $trimmed === '' ? '0' : str_replace('.', ',', $trimmed);
    }
}
