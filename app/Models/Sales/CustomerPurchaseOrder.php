<?php

namespace App\Models\Sales;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class CustomerPurchaseOrder extends Model
{
    public const STATUS_RECEIVED = 'Received';

    public const STATUS_LINKED = 'Linked to SO';

    protected $table = 'customer_purchase_orders';

    protected $primaryKey = 'customer_po_id';

    protected $fillable = [
        'po_number', 'quotation_id', 'received_date', 'attachment_path', 'attachment_original_name',
        'attachment_mime', 'attachment_size', 'notes', 'created_by',
    ];

    protected function casts(): array
    {
        return ['received_date' => 'date'];
    }

    public function quotation(): BelongsTo
    {
        return $this->belongsTo(Quotation::class, 'quotation_id', 'quotation_id')->withTrashed();
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by', 'user_id');
    }

    /** SO hasil konversi quotation yang sama (null bila belum dibuat). */
    public function salesOrder(): HasOne
    {
        return $this->hasOne(SalesOrder::class, 'quotation_id', 'quotation_id');
    }

    public function statusLabel(): string
    {
        return $this->salesOrder ? self::STATUS_LINKED : self::STATUS_RECEIVED;
    }
}
