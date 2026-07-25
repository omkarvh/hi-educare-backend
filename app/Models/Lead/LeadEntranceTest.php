<?php

namespace App\Models\Lead;

use App\Models\AdmissionEnquiry;
use App\Models\User;
use App\Traits\BelongsToSchool;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use OwenIt\Auditing\Contracts\Auditable;

/**
 * A lead's entrance test result (one per lead). Sortable for a merit list.
 */
class LeadEntranceTest extends Model implements Auditable
{
    use \OwenIt\Auditing\Auditable;
    use BelongsToSchool;

    public const RESULT_PENDING = 'pending';
    public const RESULT_PASS = 'pass';
    public const RESULT_FAIL = 'fail';
    public const RESULT_WAITLIST = 'waitlist';

    protected $fillable = [
        'school_id',
        'admission_enquiry_id',
        'scheduled_at',
        'venue',
        'max_marks',
        'obtained_marks',
        'result',
        'online_exam_id',
        'online_exam_attempt_id',
        'evaluated_by',
        'remarks',
    ];

    protected $casts = [
        'scheduled_at' => 'datetime',
        'max_marks' => 'decimal:2',
        'obtained_marks' => 'decimal:2',
    ];

    public function enquiry(): BelongsTo
    {
        return $this->belongsTo(AdmissionEnquiry::class, 'admission_enquiry_id');
    }

    public function evaluator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'evaluated_by');
    }

    /** Percentage score, or null when marks are incomplete. */
    public function getPercentageAttribute(): ?float
    {
        if ($this->obtained_marks === null || !$this->max_marks) {
            return null;
        }

        return round(((float) $this->obtained_marks / (float) $this->max_marks) * 100, 1);
    }
}
