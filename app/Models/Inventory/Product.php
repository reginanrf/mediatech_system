<?php

namespace App\Models\Inventory;

use App\Models\Sales\QuotationItem;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Product extends Model
{
    protected $table = 'products';
    protected $primaryKey = 'product_id';
    public $timestamps = false;
    protected $fillable = ['sku','product_name','category_id','product_type','unit','selling_price','purchase_price','min_stock','track_serial','is_active','deleted_at','deleted_by','deletion_reason'];
    protected function casts(): array { return ['selling_price'=>'decimal:2','purchase_price'=>'decimal:2','min_stock'=>'decimal:3','track_serial'=>'boolean','is_active'=>'boolean','deleted_at'=>'datetime']; }
    public function quotationItems(): HasMany { return $this->hasMany(QuotationItem::class, 'product_id', 'product_id'); }
    public function scopeActive($query) { return $query->where('is_active', true)->whereNull('deleted_at'); }
}
