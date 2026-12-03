<?php

namespace App\Models\CRM;

use App\Models\Sales\Quotation;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Customer extends Model
{
    protected $table = 'customers';
    protected $primaryKey = 'customer_id';
    public $timestamps = false;
    protected $fillable = ['customer_code','name','industry_sector','address','phone','email','is_active','deleted_at','deleted_by','deletion_reason'];
    protected function casts(): array { return ['is_active'=>'boolean','deleted_at'=>'datetime']; }
    public function quotations(): HasMany { return $this->hasMany(Quotation::class, 'customer_id', 'customer_id'); }
    public function scopeActive($query) { return $query->where('is_active', true)->whereNull('deleted_at'); }
}
