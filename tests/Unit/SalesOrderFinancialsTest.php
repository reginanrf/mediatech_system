<?php

namespace Tests\Unit;

use App\Models\Sales\SalesOrder;
use App\Models\Sales\SalesOrderItem;
use App\Support\Sales\SalesOrderFinancials;
use PHPUnit\Framework\TestCase;

/** Murni unit (tanpa database): tidak menyentuh DB sehingga aman dari isu isolasi tes. */
class SalesOrderFinancialsTest extends TestCase
{
    private function order(array $costs): SalesOrder
    {
        $order = (new SalesOrder())->setRawAttributes(['grand_total' => '1110000.00', 'tax_amount' => '110000.00', 'other_charges' => '0.00']);
        $items = collect($costs)->map(fn ($c) => (new SalesOrderItem())->setRawAttributes(['quantity_ordered' => '2.000', 'unit_cost_snapshot' => $c]));
        $order->setRelation('items', $items);

        return $order;
    }

    public function test_profit_is_computed_when_all_costs_known(): void
    {
        $r = SalesOrderFinancials::summarize($this->order(['300000.00', '100000.00']));
        $this->assertSame('1000000.00', $r['revenue']);
        $this->assertSame('800000.00', $r['cost']);
        $this->assertSame('200000.00', $r['profit']);
    }

    public function test_null_cost_is_unknown_not_zero(): void
    {
        $r = SalesOrderFinancials::summarize($this->order(['300000.00', null]));
        $this->assertNull($r['cost']);
        $this->assertNull($r['profit']);
    }


}
