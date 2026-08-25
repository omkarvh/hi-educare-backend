<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Per-side state of a chat thread (read cursor + denormalized unread counter).
 * Always reached through its thread, so it carries no school_id of its own.
 */
class ChatParticipant extends Model
{
    protected $guarded = [];

    protected $casts = [
        'is_muted' => 'boolean',
    ];

    public function thread(): BelongsTo
    {
        return $this->belongsTo(ChatThread::class, 'thread_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
