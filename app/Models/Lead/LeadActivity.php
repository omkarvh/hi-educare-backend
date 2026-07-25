<?php

namespace App\Models\Lead;

use App\Models\AdmissionEnquiry;
use App\Models\User;
use App\Traits\BelongsToSchool;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use OwenIt\Auditing\Contracts\Auditable;

/**
 * One entry on a lead's unified activity timeline.
 *
 * @see \App\Models\AdmissionEnquiry — the lead this belongs to.
 */
class LeadActivity extends Model implements Auditable
{
    use \OwenIt\Auditing\Auditable;
    use BelongsToSchool;

    public const TYPE_NOTE = 'note';
    public const TYPE_CALL = 'call';
    public const TYPE_WHATSAPP = 'whatsapp';
    public const TYPE_SMS = 'sms';
    public const TYPE_EMAIL = 'email';
    public const TYPE_VISIT = 'visit';
    public const TYPE_STAGE_CHANGE = 'stage_change';
    public const TYPE_FOLLOW_UP = 'follow_up';
    public const TYPE_ENTRANCE = 'entrance';
    public const TYPE_COUNSELLING = 'counselling';
    public const TYPE_DOCUMENT = 'document';
    public const TYPE_SYSTEM = 'system';

    /** Types a user can log manually from the timeline UI. */
    public const MANUAL_TYPES = [
        self::TYPE_NOTE, self::TYPE_CALL, self::TYPE_WHATSAPP, self::TYPE_SMS,
        self::TYPE_EMAIL, self::TYPE_VISIT, self::TYPE_FOLLOW_UP,
    ];

    protected $fillable = [
        'school_id',
        'admission_enquiry_id',
        'user_id',
        'type',
        'direction',
        'subject',
        'body',
        'outcome',
        'due_at',
        'completed_at',
        'meta',
    ];

    protected $casts = [
        'due_at' => 'datetime',
        'completed_at' => 'datetime',
        'meta' => 'array',
    ];

    public function enquiry(): BelongsTo
    {
        return $this->belongsTo(AdmissionEnquiry::class, 'admission_enquiry_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /** An open follow-up task (has a due date, not yet completed). */
    public function isOpenTask(): bool
    {
        return $this->due_at !== null && $this->completed_at === null;
    }
}
