<?php

namespace Tests\Unit;

use App\Enums\InvoiceStatus;
use App\Services\Sales\ResolveInvoiceStatus;
use Tests\TestCase;

class ResolveInvoiceStatusTest extends TestCase
{
    public function test_status_follows_balance_and_due_date(): void
    {
        $this->assertSame(InvoiceStatus::PAID, ResolveInvoiceStatus::determine(100, 100, now()->subDay()->toDateString()));
        $this->assertSame(InvoiceStatus::OVERDUE, ResolveInvoiceStatus::determine(100, 40, now()->subDay()->toDateString()));
        $this->assertSame(InvoiceStatus::PARTIALLY_PAID, ResolveInvoiceStatus::determine(100, 40, now()->addDay()->toDateString()));
        $this->assertSame(InvoiceStatus::OUTSTANDING, ResolveInvoiceStatus::determine(100, 0, now()->addDay()->toDateString()));
    }
}
