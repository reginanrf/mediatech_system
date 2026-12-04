<?php

namespace App\Models\Sales;

use App\Models\Inventory\Product;
use App\Support\Sales\SalesOrderFormat;
use Brick\Math\BigDecimal;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SalesOrderItem extends Model
{
    protected $table = 'sales_order_items';
    protected $primaryKey = 'so_item_id';
    public $timestamps = false;
    protected $fillable = ['sales_order_id','product_id','item_kind_snapshot','product_code_snapshot','product_name_snapshot','unit_snapshot','quantity_ordered','quantity_delivered','unit_price','unit_cost_snapshot','discount_amount','subtotal'];

    // ---- Ditambahkan modul Sales Order (additive) ----

    public function salesOrder(): BelongsTo { return $this->belongsTo(SalesOrder::class, 'sales_order_id', 'sales_order_id'); }
    public function product(): BelongsTo { return $this->belongsTo(Product::class, 'product_id', 'product_id'); }

    /**
     * Barang fisik = item yang diserahkan lewat Delivery Note.
     * item_kind_snapshot bisa NULL pada data lama (migrasi 2026_11_25 sengaja tidak menebak jenisnya);
     * baris tersebut tidak dihitung sebagai fisik sampai jenisnya diketahui.
     */
    public function isPhysical(): bool
    {
        return $this->item_kind_snapshot === 'Barang';
    }

    /** Barang manual tanpa Product ID belum bisa diproses Inventory (PR-INT-04). */
    public function needsInventoryMapping(): bool
    {
        return $this->isPhysical() && $this->product_id === null;
    }

    public function quantityLabel(): string
    {
        return SalesOrderFormat::quantity((string) $this->getRawOriginal('quantity_ordered')).' '.$this->unit_snapshot;
    }

    /** Sisa pesanan = dipesan - terkirim (tidak pernah negatif). */
   public function remainingQuantity(): string
{
    $attributes = $this->getAttributes();

    $rawOrdered = $attributes['quantity_ordered'] ?? $this->getRawOriginal('quantity_ordered');
    $rawDelivered = $attributes['quantity_delivered'] ?? $this->getRawOriginal('quantity_delivered');

    $ordered = ($rawOrdered === null || trim((string) $rawOrdered) === '')
        ? '0'
        : trim((string) $rawOrdered);

    $delivered = ($rawDelivered === null || trim((string) $rawDelivered) === '')
        ? '0'
        : trim((string) $rawDelivered);

    $remaining = BigDecimal::of($ordered)->minus($delivered);

    if ($remaining->isNegative()) {
        return '0.000';
    }

    return (string) $remaining->toScale(3, \Brick\Math\RoundingMode::HALF_UP);
}
}
