<?php

namespace App\Support;

final class MoneyDisplay
{
    public static function isOutflow(?string $type): bool
    {
        return in_array($type, ['Pengeluaran', 'Cash Out'], true);
    }

    public static function signed(float|string|null $amount, bool $outflow): string
    {
        $formatted = number_format(abs((float) $amount), 2, ',', '.');

        return ($outflow ? '− ' : '+ ').$formatted;
    }
}
