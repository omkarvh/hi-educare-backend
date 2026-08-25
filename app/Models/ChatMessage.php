<?php

namespace App\Models;

use App\Support\Media;
use App\Traits\BelongsToSchool;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * A chat message. Soft delete = participant "unsend": the body disappears from
 * the apps but the row survives for the school-admin audit trail.
 *
 * NOTE: never define booted() here — BelongsToSchool provides it.
 */
class ChatMessage extends Model
{
    use BelongsToSchool, SoftDeletes;

    protected $guarded = [];

    public function thread(): BelongsTo
    {
        return $this->belongsTo(ChatThread::class, 'thread_id');
    }

    public function sender(): BelongsTo
    {
        return $this->belongsTo(User::class, 'sender_id');
    }

    /** API shape shared by the staff and parent apps. */
    public function toApiArray(): array
    {
        $deleted = $this->trashed();

        return [
            'id' => $this->id,
            'thread_id' => $this->thread_id,
            'sender_id' => $this->sender_id,
            'body' => $deleted ? null : $this->body,
            'attachment_url' => $deleted ? null : Media::url($this->attachment_path),
            'attachment_type' => $deleted ? null : $this->attachment_type,
            'attachment_name' => $deleted ? null : $this->attachment_name,
            'is_deleted' => $deleted,
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
