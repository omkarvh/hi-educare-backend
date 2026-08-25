<?php

namespace App\Models;

use App\Traits\BelongsToSchool;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * One student's answer to one question.
 *
 * This model previously had NO tenant scoping at all — no school_id column and
 * no BelongsToSchool — while the API controller carried a comment asserting the
 * trait set one. Nothing leaked, because answers were only ever reached through
 * an already-scoped attempt, but every direct query on this table was
 * cross-tenant by default. Both the column and the trait are now here, ahead of
 * the analytics work that will query this table directly.
 *
 * `response` is the typed answer (multi-select arrays, matching pairs, blank
 * maps); `submitted_answer` is the legacy varchar, still dual-written for
 * single-choice types so the existing result views keep rendering.
 *
 * `is_correct` is nullable and NULL is not "no": it means a human has not
 * graded it yet.
 */
class OnlineExamAnswer extends Model
{
    use HasFactory, BelongsToSchool;

    public const REVIEW_PENDING = 'pending';
    public const REVIEW_GRADED = 'graded';

    protected $fillable = [
        'school_id', 'online_exam_attempt_id', 'question_bank_id',
        'online_exam_question_id', 'submitted_answer', 'response',
        'is_correct', 'marks_awarded', 'review_status', 'reviewed_by',
        'reviewer_comment', 'time_spent_seconds', 'is_marked_for_review',
        'visited_at', 'meta',
    ];

    protected $casts = [
        'response'             => 'array',
        'meta'                 => 'array',
        'is_correct'           => 'boolean',
        'marks_awarded'        => 'float',
        'is_marked_for_review' => 'boolean',
        'visited_at'           => 'datetime',
    ];

    public function attempt()
    {
        return $this->belongsTo(OnlineExamAttempt::class, 'online_exam_attempt_id');
    }

    public function question()
    {
        return $this->belongsTo(QuestionBank::class, 'question_bank_id');
    }

    /** The paper row, which carries any per-paper marks override. */
    public function examQuestion()
    {
        return $this->belongsTo(OnlineExamQuestion::class, 'online_exam_question_id');
    }

    public function reviewer()
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function needsReview(): bool
    {
        return $this->review_status === self::REVIEW_PENDING;
    }

    /** The manual grading queue reads exactly this. */
    public function scopePendingReview(Builder $query): Builder
    {
        return $query->where('review_status', self::REVIEW_PENDING);
    }
}
