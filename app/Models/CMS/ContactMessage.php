<?php

namespace App\Models\CMS;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Pesan yang dikirim pengunjung melalui formulir "Hubungi kami" di website. */
class ContactMessage extends Model
{
    protected $table = 'contact_messages';

    protected $primaryKey = 'message_id';

    public $timestamps = false;

    protected $fillable = [
        'name', 'email', 'phone', 'message', 'ip_address', 'user_agent',
        'is_read', 'read_at', 'read_by', 'created_at',
    ];

    protected function casts(): array
    {
        return ['is_read' => 'boolean', 'read_at' => 'datetime', 'created_at' => 'datetime'];
    }

    public function readBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'read_by', 'user_id');
    }

    public function scopeUnread($query)
    {
        return $query->where('is_read', false);
    }
}
