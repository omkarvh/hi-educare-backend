<?php

namespace App\Models;

use App\Services\OnlineExam\Support\ExamSettings;
use App\Traits\BelongsToSchool;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use OwenIt\Auditing\Contracts\Auditable;

/**
 * An online paper.
 *
 * Two independent axes, and keeping them apart is the point:
 *
 *  - `publish_state` (draft | published | archived) — the editorial lifecycle.
 *    Decides whether students can see the paper at all.
 *  - `windowState()` (upcoming | active | completed) — where the clock sits
 *    relative to the schedule. Derived, never stored.
 *
 * The old enum(pending,active,completed) `status` column tried to be both and
 * was silently shadowed by an accessor, so it was never once read. Dropped in
 * P2.
 */
class OnlineExam extends Model implements Auditable
{
    use HasFactory, BelongsToSchool, SoftDeletes;
    use \OwenIt\Auditing\Auditable;

    public const TYPE_EXAM = 'exam';
    public const TYPE_QUIZ = 'quiz';
    public const TYPE_PRACTICE = 'practice';

    protected $fillable = [
        'school_id',
        'academic_session_id',
        'school_class_id',
        'section_id',
        'subject_id',
        'title',
        'type',
        'publish_state',
        'instructions_html',
        'duration_minutes',
        'start_time',
        'end_time',
        'total_marks',
        'passing_marks',
        'pass_percentage',
        'settings',
        'created_by',
        'practice_for_student_id',
        'meta',
    ];

    protected $casts = [
        'start_time'      => 'datetime',
        'end_time'        => 'datetime',
        'settings'        => 'array',
        'meta'            => 'array',
        'total_marks'     => 'float',
        'pass_percentage' => 'float',
    ];

    // ---------------------------------------------------------------- relations

    public function schoolClass()
    {
        return $this->belongsTo(SchoolClass::class);
    }

    public function section()
    {
        return $this->belongsTo(Section::class);
    }

    public function subject()
    {
        return $this->belongsTo(Subject::class);
    }

    public function academicSession()
    {
        return $this->belongsTo(AcademicSession::class);
    }

    /**
     * The bank rows on this paper, ordered by the pivot's `position` — the
     * player used to depend on insertion order, which was never guaranteed.
     */
    public function questions()
    {
        return $this->belongsToMany(QuestionBank::class, 'online_exam_questions')
            ->withPivot(['id', 'position', 'marks', 'negative_marks'])
            ->orderBy('online_exam_questions.position');
    }

    /** The pivot rows themselves, for per-paper marks overrides. */
    public function examQuestions()
    {
        return $this->hasMany(OnlineExamQuestion::class)->orderBy('position');
    }

    /** Ordered sections. Every paper has at least one (see the P2 backfill). */
    public function sections()
    {
        return $this->hasMany(OnlineExamSection::class)->orderBy('position');
    }

    public function schedules()
    {
        return $this->hasMany(OnlineExamSchedule::class)->orderBy('starts_at');
    }

    /**
     * The section a flat paper implicitly has, created by the backfill. Used
     * when adding questions to a paper the builder has not sectioned.
     */
    public function defaultSection(): OnlineExamSection
    {
        return $this->sections()->orderBy('position')->first()
            ?? $this->sections()->create([
                'school_id' => $this->school_id,
                'name'      => 'Section 1',
                'position'  => 1,
            ]);
    }

    /**
     * Typed reader over the `settings` JSON, with every default in one place.
     *
     * Deliberately NOT named settings() — that is the raw array attribute, and
     * a method sharing the name would leave every call site ambiguous about
     * which one it is getting.
     */
    public function examSettings(): ExamSettings
    {
        return ExamSettings::for($this);
    }

    public function attempts()
    {
        return $this->hasMany(OnlineExamAttempt::class);
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    // -------------------------------------------------------------------- state

    /**
     * Where the exam sits relative to its scheduling window: upcoming, active
     * or completed. Says nothing about whether it has been published.
     */
    public function windowState(): string
    {
        $now = Carbon::now();

        if ($this->start_time && $now->isBefore($this->start_time)) {
            return 'upcoming';
        }

        if ($this->end_time && $now->isAfter($this->end_time)) {
            return 'completed';
        }

        return 'active';
    }

    public function isPractice(): bool
    {
        return $this->type === self::TYPE_PRACTICE;
    }

    /**
     * An ad-hoc "practise my weak topics" set generated for one student.
     *
     * These are real papers — real sections, real pivot rows, real attempts, so
     * the player, grader, result presenter and mastery report all work on them
     * unchanged. They are simply not part of the school's catalogue: no teacher
     * made them and no other student can sit them.
     */
    public function isAdHocPractice(): bool
    {
        return $this->practice_for_student_id !== null;
    }

    public function isPublished(): bool
    {
        // Rows created before publish_state existed default to 'published', so
        // a null here means visible rather than accidentally hidden.
        return ($this->publish_state ?? 'published') === 'published';
    }

    /**
     * Whether a student may see their result for this paper yet — the single
     * authoritative answer for every student-facing result surface (web + app).
     *
     * Modes (from settings.show_result_mode):
     *   immediate   — visible as soon as the attempt is graded (default).
     *   after_close — held until every scheduled window has closed.
     *   scheduled   — held until settings.result_release_at.
     *   manual      — held until the teacher presses "Publish results".
     *
     * Practice always shows instantly (it grades as you go). Unknown modes fail
     * OPEN to immediate, matching the pre-P4 behaviour so no existing paper is
     * accidentally hidden.
     */
    public function resultsReleased(?\Illuminate\Support\Carbon $now = null): bool
    {
        if ($this->isPractice()) {
            return true;
        }

        $now ??= \Illuminate\Support\Carbon::now();
        $settings = $this->examSettings();

        return match ($settings->showResultMode()) {
            'after_close' => $this->allWindowsClosed($now),
            'scheduled'   => ($at = $settings->resultReleaseAt()) !== null && $now->greaterThanOrEqualTo($at),
            'manual'      => $settings->resultsManuallyReleased(),
            default       => true, // immediate + any unknown value
        };
    }

    /** True once no scheduled window is still open or upcoming. */
    private function allWindowsClosed(\Illuminate\Support\Carbon $now): bool
    {
        $latestEnd = $this->schedules()->max('ends_at');

        // No schedules at all → nothing gates the result; treat as released.
        return $latestEnd === null || $now->greaterThan(\Illuminate\Support\Carbon::parse($latestEnd));
    }

    // ------------------------------------------------------------------- scopes

    public function scopePublished(Builder $query): Builder
    {
        return $query->where(function (Builder $q) {
            $q->whereNull('publish_state')->orWhere('publish_state', 'published');
        });
    }

    public function scopeOfType(Builder $query, string $type): Builder
    {
        return $query->where('type', $type);
    }

    /**
     * Every catalogue listing must apply this: teacher paper lists, the student
     * exam list, the module dashboard. Ad-hoc practice sets are per-student
     * scratch papers and would otherwise pile up in all of them.
     *
     * Deliberately NOT a global scope. A global scope would also fire on the
     * `onlineExam` relation, so an ad-hoc attempt's result screen would find no
     * parent paper and break. The invariant is held by tests per surface, not
     * by a default that silently breaks reads.
     */
    public function scopeCatalogue(Builder $query): Builder
    {
        return $query->whereNull('practice_for_student_id');
    }

    /** The inverse — one student's own ad-hoc practice sets. */
    public function scopeAdHocFor(Builder $query, int $studentId): Builder
    {
        return $query->where('practice_for_student_id', $studentId);
    }
}
