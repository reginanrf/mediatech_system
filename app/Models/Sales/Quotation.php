<?php

namespace App\Models\Sales;

use App\Models\CRM\Customer;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class Quotation extends Model
{
    use SoftDeletes;

    protected $table = 'quotations';

    protected $primaryKey = 'quotation_id';

    protected $fillable = [
        'quotation_number', 'customer_id', 'created_by', 'salesperson_user_id',
        'created_from_quotation_id', 'quotation_date', 'valid_until',
        'bill_to_name_snapshot', 'bill_to_address_snapshot', 'contact_phone_snapshot',
        'attention_snapshot', 'payment_terms_snapshot', 'subtotal', 'discount_amount',
        'tax_rate', 'tax_amount', 'other_charges', 'grand_total', 'notes', 'status',
        'deleted_at', 'deleted_by', 'deletion_reason',
    ];

    protected function casts(): array
    {
        return [
            'quotation_date' => 'date', 'valid_until' => 'date', 'deleted_at' => 'datetime',
            'subtotal' => 'decimal:2', 'discount_amount' => 'decimal:2',
            'tax_rate' => 'decimal:4', 'tax_amount' => 'decimal:2',
            'other_charges' => 'decimal:2', 'grand_total' => 'decimal:2',
        ];
    }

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

    public function deletedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'deleted_by', 'user_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(QuotationItem::class, 'quotation_id', 'quotation_id');
    }

    public function createdFrom(): BelongsTo
    {
        return $this->belongsTo(self::class, 'created_from_quotation_id', 'quotation_id');
    }

    public function createdQuotations(): HasMany
    {
        return $this->hasMany(self::class, 'created_from_quotation_id', 'quotation_id');
    }

    public function salesOrder(): HasOne
    {
        return $this->hasOne(SalesOrder::class, 'quotation_id', 'quotation_id');
    }

    public function scopeNotDeleted($query)
    {
        return $query->withoutTrashed();
    }

    public function forceDelete(): bool
    {
        // Quotation Trash is retained indefinitely, including for internal model callers.
        return false;
    }
}
