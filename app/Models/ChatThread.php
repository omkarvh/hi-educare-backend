<?php

namespace App\Models;

use App\Traits\BelongsToSchool;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * One teacher↔(student|parent) conversation.
 *
 * `teacher_id` / `counterpart_id` are User ids; `student_id` is the Student the
 * conversation is about (the context anchor, set for BOTH thread types).
 * `section_id` is a snapshot at creation time, display only — chat is
 * people-scoped and must never be filtered by the academic-session pin.
 *
 * NOTE: never define booted() here — BelongsToSchool provides it (SchoolScope +
 * auto school_id) and an override silently disables tenancy.
 */
class ChatThread extends Model
{
    use BelongsToSchool;

    public const TYPE_TEACHER_STUDENT = 'teacher_student';
    public const TYPE_TEACHER_PARENT = 'teacher_parent';

    protected $guarded = [];

    protected $casts = [
        'last_message_at' => 'datetime',
        'is_frozen' => 'boolean',
    ];

    public function teacher(): BelongsTo
    {
        return $this->belongsTo(User::class, 'teacher_id');
    }

    public function counterpart(): BelongsTo
    {
        return $this->belongsTo(User::class, 'counterpart_id');
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class)->withoutGlobalScope(\App\Scopes\SchoolScope::class);
    }

    public function section(): BelongsTo
    {
        return $this->belongsTo(Section::class)->withoutGlobalScope(\App\Scopes\SchoolScope::class);
    }

    public function participants(): HasMany
    {
        return $this->hasMany(ChatParticipant::class, 'thread_id');
    }

    public function messages(): HasMany
    {
        return $this->hasMany(ChatMessage::class, 'thread_id');
    }

    public function lastMessage(): BelongsTo
    {
        return $this->belongsTo(ChatMessage::class, 'last_message_id')->withTrashed();
    }

    /** The participant row for the given user, or null when not a member. */
    public function participantFor(int $userId): ?ChatParticipant
    {
        return $this->participants->firstWhere('user_id', $userId);
    }

    /** The "other side" user id for a member of this thread. */
    public function otherUserId(int $userId): int
    {
        return $this->teacher_id === $userId ? $this->counterpart_id : $this->teacher_id;
    }
}
