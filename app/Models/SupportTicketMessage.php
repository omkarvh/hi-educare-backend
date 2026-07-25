<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One message in a support ticket thread. Reached only through the (scoped)
 * SupportTicket, so it carries no school_id and no scope of its own.
 */
class SupportTicketMessage extends Model
{
    use HasFactory;

    protected $fillable = [
        'support_ticket_id', 'user_id', 'author_type',
        'body', 'attachment_path', 'attachment_name',
    ];

    public function ticket(): BelongsTo
    {
        return $this->belongsTo(SupportTicket::class, 'support_ticket_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function isFromPlatform(): bool
    {
        return $this->author_type === 'superadmin';
    }

    public function hasAttachment(): bool
    {
        return ! empty($this->attachment_path);
    }
}
