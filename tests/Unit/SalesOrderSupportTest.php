<?php

namespace Tests\Unit;

use App\Enums\SalesOrderStatus;
use App\Models\Sales\SalesOrderItem;
use App\Support\Sales\SalesOrderFormat;
use PHPUnit\Framework\TestCase;

/** Tes murni (tanpa database) untuk helper tampilan dan aturan item Sales Order. */
class SalesOrderSupportTest extends TestCase
{
    public function test_quantity_trims_trailing_zeros(): void
    {
        $this->assertSame('10', SalesOrderFormat::quantity('10.000'));
        $this->assertSame('10,5', SalesOrderFormat::quantity('10.500'));
        $this->assertSame('0', SalesOrderFormat::quantity('0.000'));
        $this->assertSame('7', SalesOrderFormat::quantity('7'));
    }

    public function test_only_barang_items_count_as_physical(): void
    {
        $this->assertTrue((new SalesOrderItem(['item_kind_snapshot' => 'Barang']))->isPhysical());
        $this->assertFalse((new SalesOrderItem(['item_kind_snapshot' => 'Jasa']))->isPhysical());
        // Data lama tanpa jenis tidak ditebak.
        $this->assertFalse((new SalesOrderItem([]))->isPhysical());
    }

    public function test_manual_barang_without_product_needs_inventory_mapping(): void
    {
        $this->assertTrue((new SalesOrderItem(['item_kind_snapshot' => 'Barang', 'product_id' => null]))->needsInventoryMapping());
        $this->assertFalse((new SalesOrderItem(['item_kind_snapshot' => 'Barang', 'product_id' => 5]))->needsInventoryMapping());
        $this->assertFalse((new SalesOrderItem(['item_kind_snapshot' => 'Jasa', 'product_id' => null]))->needsInventoryMapping());
    }

    public function test_remaining_quantity_never_negative(): void
    {
        $item = new SalesOrderItem();
        $item->setRawAttributes(['quantity_ordered' => '10.000', 'quantity_delivered' => '4.000']);
        $this->assertSame('6.000', $item->remainingQuantity());

        $item->setRawAttributes(['quantity_ordered' => '10.000', 'quantity_delivered' => '12.000']);
        $this->assertSame('0.000', $item->remainingQuantity());
    }

    public function test_status_values_and_badges(): void
    {
        $this->assertSame(['Open', 'Processing', 'Completed', 'Cancelled'], SalesOrderStatus::values());
        $this->assertStringContainsString('red', SalesOrderStatus::badgeClasses('Cancelled'));
        $this->assertStringContainsString('neutral', SalesOrderStatus::badgeClasses('Tidak dikenal'));
    }
}
