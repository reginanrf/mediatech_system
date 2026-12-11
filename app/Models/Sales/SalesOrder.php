<?php

namespace App\Models\Sales;

use App\Enums\SalesOrderStatus;
use App\Models\CRM\Customer;
use App\Models\Inventory\GoodsIssue;
use App\Models\User;
use Brick\Math\BigDecimal;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class SalesOrder extends Model
{
    use HasFactory;

    protected $table = 'sales_orders';

    protected $primaryKey = 'sales_order_id';

    protected $fillable = ['so_number', 'customer_id', 'quotation_id', 'created_by', 'salesperson_user_id', 'reference_number', 'sales_name_snapshot', 'sold_to_name_snapshot', 'sold_to_address_snapshot', 'ship_to_name_snapshot', 'ship_to_address_snapshot', 'contact_phone_snapshot', 'attention_snapshot', 'payment_terms_snapshot', 'order_date', 'delivery_date', 'shipment_method', 'peripheral_notes', 'subtotal', 'discount_amount', 'tax_rate', 'tax_amount', 'other_charges', 'total_amount', 'grand_total', 'status'];

    protected function casts(): array
    {
        return ['order_date' => 'date', 'delivery_date' => 'date', 'subtotal' => 'decimal:2', 'discount_amount' => 'decimal:2', 'tax_rate' => 'decimal:4', 'tax_amount' => 'decimal:2', 'other_charges' => 'decimal:2', 'total_amount' => 'decimal:2', 'grand_total' => 'decimal:2', 'cancelled_at' => 'datetime'];
    }

    public function quotation(): BelongsTo
    {
        return $this->belongsTo(Quotation::class, 'quotation_id', 'quotation_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(SalesOrderItem::class, 'sales_order_id', 'sales_order_id');
    }

    // ---- Ditambahkan modul Sales Order (additive; tidak mengubah fillable/casts milik Quotation) ----

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class, 'customer_id', 'customer_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by', 'user_id');
    }

    public function salesperson(): BelongsTo
    {
        return $this->belongsTo(User::class, 'salesperson_user_id', 'user_id');
    }

    public function canceller(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cancelled_by', 'user_id');
    }

    /** Customer PO yang diregistrasi untuk quotation sumber SO ini (yang terbaru bila ada lebih dari satu). */
    public function customerPurchaseOrder(): HasOne
    {
        return $this->hasOne(CustomerPurchaseOrder::class, 'quotation_id', 'quotation_id')->latestOfMany('customer_po_id');
    }

    // [RELASI MODUL: Invoice]    invoices()          -> invoices.sales_order_id
    // [RELASI MODUL: Komisi]     commissionPayouts() -> commission_payouts.sales_order_id

    public function isCancelled(): bool
    {
        return $this->status === SalesOrderStatus::Cancelled->value;
    }

    /** Ringkasan produk untuk kolom "Produk" (butuh eager load items). */
    public function productSummary(): string
    {
        return $this->items
            ->map(fn (SalesOrderItem $i) => $i->product_name_snapshot.' ('.$i->quantityLabel().')')
            ->implode(', ');
    }

    /**
     * Ringkasan pengiriman (dipesan vs terkirim) hanya untuk item Barang.
     * Item Jasa tidak diserahkan lewat Delivery Note (handover §11.2) sehingga tidak dihitung.
     *
     * @return array{ordered: string, delivered: string}
     */
    public function deliverySummary(): array
    {
        $ordered = BigDecimal::zero();
        $delivered = BigDecimal::zero();
        foreach ($this->items->filter(fn (SalesOrderItem $i) => $i->countsTowardDelivery()) as $item) {
            $ordered = $ordered->plus((string) ($item->getRawOriginal('quantity_ordered') ?: '0'));
            $delivered = $delivered->plus((string) ($item->getRawOriginal('quantity_delivered') ?: '0'));
        }

        return ['ordered' => (string) $ordered->toScale(3), 'delivered' => (string) $delivered->toScale(3)];
    }

    public function goodsIssues(): HasMany
    {
        return $this->hasMany(GoodsIssue::class, 'sales_order_id');
    }
}
