<?php

namespace App\Models;

use App\Traits\BelongsToSchool;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use OwenIt\Auditing\Contracts\Auditable;

/**
 * One student's sitting of one paper.
 *
 * `attempt_number` replaced the old UNIQUE(exam, student) ceiling, which made
 * re-attempts — and therefore practice sets — impossible. Every historical row
 * is attempt #1.
 *
 * `max_score` is a snapshot taken when the attempt starts, not a live read of
 * the paper's total: editing a paper afterwards must never silently rewrite
 * what a past result meant.
 */
class OnlineExamAttempt extends Model implements Auditable
{
    use HasFactory, BelongsToSchool;
    use \OwenIt\Auditing\Auditable;

    public const STATUS_IN_PROGRESS = 'in-progress';
    public const STATUS_PAUSED = 'paused';
    public const STATUS_PENDING_REVIEW = 'submitted_pending_review';
    public const STATUS_COMPLETED = 'completed';

    protected $fillable = [
        'school_id', 'online_exam_id', 'online_exam_schedule_id',
        'student_id', 'attempt_number', 'seed',
        'attempt_started_at', 'attempt_ended_at', 'last_activity_at',
        'paused_at', 'remaining_seconds',
        'score', 'max_score', 'percentage', 'result_status', 'status',
        'is_practice', 'submitted_via', 'auto_submitted', 'submit_reason',
        'violation_count', 'meta',
    ];

    protected $casts = [
        'attempt_started_at' => 'datetime',
        'attempt_ended_at'   => 'datetime',
        'last_activity_at'   => 'datetime',
        'paused_at'          => 'datetime',
        'score'              => 'float',
        'max_score'          => 'float',
        'percentage'         => 'float',
        'is_practice'        => 'boolean',
        'auto_submitted'     => 'boolean',
        'meta'               => 'array',
    ];

    /** Heartbeat columns would otherwise dominate the audit trail. */
    protected $auditExclude = ['last_activity_at', 'remaining_seconds'];

    public function student()
    {
        return $this->belongsTo(Student::class);
    }

    public function exam()
    {
        return $this->belongsTo(OnlineExam::class, 'online_exam_id');
    }

    public function answers()
    {
        return $this->hasMany(OnlineExamAnswer::class);
    }

    public function schedule()
    {
        return $this->belongsTo(OnlineExamSchedule::class, 'online_exam_schedule_id');
    }

    /** Per-section timing and score, for sectioned papers. */
    public function attemptSections()
    {
        return $this->hasMany(OnlineExamAttemptSection::class);
    }

    public function isFinished(): bool
    {
        return in_array($this->status, [self::STATUS_COMPLETED, self::STATUS_PENDING_REVIEW], true);
    }

    public function isOpen(): bool
    {
        return !$this->isFinished();
    }

    /** True while at least one answer is still waiting on a human grader. */
    public function awaitsReview(): bool
    {
        return $this->status === self::STATUS_PENDING_REVIEW;
    }

    /** Finished attempts only — what rank, analytics and averages count. */
    public function scopeGraded(Builder $query): Builder
    {
        return $query->whereIn('status', [self::STATUS_COMPLETED, self::STATUS_PENDING_REVIEW])
            ->whereNotNull('attempt_ended_at');
    }

    /**
     * Seconds between start and submit. Always non-negative — guards against
     * the reversed-argument trap diffInSeconds() invites, which the legacy
     * ranking code hit (it sorted by a negative duration).
     */
    public function timeTakenSeconds(): int
    {
        if (!$this->attempt_started_at || !$this->attempt_ended_at) {
            return 0;
        }

        return (int) abs($this->attempt_ended_at->diffInSeconds($this->attempt_started_at));
    }
}
