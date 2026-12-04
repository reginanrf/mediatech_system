<?php

namespace App\Enums;

enum SalesOrderStatus: string
{
    case Open = 'Open';
    case Processing = 'Processing';
    case Completed = 'Completed';
    case Cancelled = 'Cancelled';

    /** @return list<string> */
    public static function values(): array
    {
        return array_map(fn (self $s) => $s->value, self::cases());
    }

    public static function badgeClasses(?string $status): string
    {
        return match ($status) {
            self::Completed->value => 'bg-emerald-50 text-emerald-700',
            self::Cancelled->value => 'bg-red-50 text-red-700',
            self::Processing->value => 'bg-blue-50 text-blue-700',
            self::Open->value => 'bg-amber-50 text-amber-700',
            default => 'bg-neutral-100 text-neutral-700',
        };
    }
}
