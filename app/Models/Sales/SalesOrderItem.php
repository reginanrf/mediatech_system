<?php

namespace App\Models\Sales;

use App\Models\Inventory\GoodsIssueItem;
use App\Models\Inventory\Product;
use App\Support\Sales\SalesOrderFormat;
use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SalesOrderItem extends Model
{
    use HasFactory;

    protected $table = 'sales_order_items';

    protected $primaryKey = 'so_item_id';

    public $timestamps = false;

    protected $fillable = ['sales_order_id', 'product_id', 'item_kind_snapshot', 'product_code_snapshot', 'product_name_snapshot', 'unit_snapshot', 'quantity_ordered', 'quantity_delivered', 'unit_price', 'unit_cost_snapshot', 'discount_amount', 'subtotal'];

    // ---- Ditambahkan modul Sales Order (additive) ----

    public function salesOrder(): BelongsTo
    {
        return $this->belongsTo(SalesOrder::class, 'sales_order_id', 'sales_order_id');
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class, 'product_id', 'product_id');
    }

    /**
     * Barang fisik = item yang diserahkan lewat Delivery Note.
     * item_kind_snapshot bisa NULL pada data lama (migrasi 2026_11_25 sengaja tidak menebak jenisnya);
     * baris tersebut tidak dihitung sebagai fisik sampai jenisnya diketahui.
     */
    public function isPhysical(): bool
    {
        return strcasecmp((string) $this->item_kind_snapshot, 'Barang') === 0;
    }

    /**
     * Baris yang masuk kolom pengiriman: barang, atau data lama yang jenisnya belum terisi
     * selama produknya bukan jasa.
     */
    public function countsTowardDelivery(): bool
    {
        $kind = strtolower(trim((string) $this->item_kind_snapshot));
        if ($kind === 'jasa') {
            return false;
        }
        if ($kind === 'barang') {
            return true;
        }

        $type = $this->relationLoaded('product') ? $this->product?->product_type : null;
        if ($type instanceof \App\Enums\ProductType) {
            return $type === \App\Enums\ProductType::GOODS;
        }

        return $kind === '';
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

        return (string) $remaining->toScale(3, RoundingMode::HALF_UP);
    }

    protected function casts(): array
    {
        return ['quantity_ordered' => 'decimal:3', 'quantity_delivered' => 'decimal:3', 'unit_price' => 'decimal:2', 'unit_cost_snapshot' => 'decimal:2', 'discount_amount' => 'decimal:2', 'subtotal' => 'decimal:2'];
    }

    public function goodsIssueItems(): HasMany
    {
        return $this->hasMany(GoodsIssueItem::class, 'so_item_id');
    }
}
