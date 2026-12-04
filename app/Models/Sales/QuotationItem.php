<?php

namespace App\Models\Sales;

use App\Models\Inventory\Product;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class QuotationItem extends Model
{
    protected $table = 'quotation_items';

    protected $primaryKey = 'quotation_item_id';

    public $timestamps = false;

    protected $fillable = ['quotation_id', 'product_id', 'item_kind_snapshot', 'product_code_snapshot', 'product_name_snapshot', 'unit_snapshot', 'quantity', 'unit_price', 'unit_cost_snapshot', 'discount', 'subtotal'];

    protected function casts(): array
    {
        return ['quantity' => 'decimal:0', 'unit_price' => 'decimal:2', 'unit_cost_snapshot' => 'decimal:2', 'discount' => 'decimal:2', 'subtotal' => 'decimal:2'];
    }

    public function quotation(): BelongsTo
    {
        return $this->belongsTo(Quotation::class, 'quotation_id', 'quotation_id');
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class, 'product_id', 'product_id');
    }
}
