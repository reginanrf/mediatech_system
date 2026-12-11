<?php

namespace App\Services\Sales;

use App\Enums\InvoiceStatus;
use Illuminate\Support\Carbon;

final class ResolveInvoiceStatus
{
    public static function determine(float $grandTotal, float $paidAmount, mixed $dueDate): InvoiceStatus
    {
        $remaining = round($grandTotal - $paidAmount, 2);
        $due = $dueDate ? Carbon::parse($dueDate)->toDateString() : null;
        $overdue = $due !== null && $due < now()->toDateString();

        if ($remaining <= 0) {
            return InvoiceStatus::PAID;
        }

        if ($overdue) {
            return InvoiceStatus::OVERDUE;
        }

        if ($paidAmount > 0) {
            return InvoiceStatus::PARTIALLY_PAID;
        }

        return InvoiceStatus::OUTSTANDING;
    }
}
