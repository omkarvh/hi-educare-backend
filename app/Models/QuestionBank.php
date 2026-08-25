<?php

namespace App\Models;

use App\Traits\BelongsToSchool;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;
use OwenIt\Auditing\Contracts\Auditable;

/**
 * One question in a school's bank.
 *
 * `content` and `answer_key` are type-specific payloads — never read them
 * directly. Go through QuestionTypeRegistry::for($question), which returns the
 * class that knows how to render, normalize and grade this particular shape.
 *
 * `options` / `correct_answer` are the pre-upgrade MCQ columns. They are still
 * dual-written for one release so a rollback is possible, and the legacy choice
 * keys ('A'…'D') were carried over verbatim as the new choice ids — which is
 * why historical answers still grade correctly.
 *
 * The old getShuffledOptions() helper was removed: nothing ever called it (the
 * player rendered $question->options directly, so shuffling never actually
 * happened), and shuffling is now the type class's job because it has to be
 * deterministic per attempt rather than random per render.
 */
class QuestionBank extends Model implements Auditable
{
    use HasFactory, BelongsToSchool, SoftDeletes;
    use \OwenIt\Auditing\Auditable;

    protected $fillable = [
        'school_id', 'code', 'subject_id', 'school_class_id', 'question',
        'question_type', 'content', 'answer_key', 'difficulty',
        'options', 'correct_answer', 'marks', 'negative_marks',
        'solution_html', 'hint_html', 'tags', 'parent_question_id', 'position',
        'language', 'is_active', 'practice_excluded', 'created_by', 'meta',
        'question_topic_id',
    ];

    protected $casts = [
        'options'              => 'array',
        'content'              => 'array',
        'answer_key'           => 'array',
        'tags'                 => 'array',
        'meta'                 => 'array',
        'marks'                => 'float',
        'negative_marks'       => 'float',
        'is_active'            => 'boolean',
        'practice_excluded'    => 'boolean',
        'observed_difficulty'  => 'float',
        'discrimination_index' => 'float',
        'calibrated_at'        => 'datetime',
    ];

    /**
     * A backstop, not the mechanism: the only sanctioned student-facing
     * serializer is QuestionType::studentPayload(). A controller that returns
     * $question->toArray() during a live attempt is still a bug — this just
     * stops it being a leaking one.
     */
    protected $hidden = ['answer_key', 'correct_answer', 'solution_html'];

    /** Churn columns that would bury the meaningful audit entries. */
    protected $auditExclude = [
        'usage_count', 'attempt_count', 'observed_difficulty',
        'discrimination_index', 'calibrated_at', 'calibration_state',
    ];

    /**
     * NOTE: this is boot(), NOT booted(). BelongsToSchool defines booted() to
     * install SchoolScope; defining booted() here would silently shadow the
     * trait and leak every school's questions into every other school's bank.
     */
    protected static function boot(): void
    {
        parent::boot();

        static::creating(function (self $question) {
            if (empty($question->code)) {
                $question->code = 'que_' . Str::lower(Str::random(11));
            }

            if (empty($question->question_type)) {
                $question->question_type = 'mcq_single';
            }
        });

        // Only on a HARD delete. A soft-deleted question can be restored, and
        // wiping its media on the soft delete would restore it empty.
        static::forceDeleted(function (self $question) {
            $question->attachments()->get()->each->delete();
        });
    }

    public function subject()
    {
        return $this->belongsTo(Subject::class);
    }

    public function schoolClass()
    {
        return $this->belongsTo(SchoolClass::class);
    }

    /** The comprehension passage this question hangs off, if any. */
    public function parentQuestion()
    {
        return $this->belongsTo(self::class, 'parent_question_id');
    }

    /** Sub-questions, when this row is a comprehension container. */
    public function childQuestions()
    {
        return $this->hasMany(self::class, 'parent_question_id')->orderBy('position');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function topic()
    {
        return $this->belongsTo(QuestionTopic::class, 'question_topic_id');
    }

    /** Image / audio / video / PDF attached to this question. */
    public function attachments()
    {
        return $this->hasMany(QuestionAttachment::class)->orderBy('position');
    }

    /** Rows that can go on a paper: active, and not a passage container. */
    public function scopeAssignable(Builder $query): Builder
    {
        return $query->where('is_active', true)
            ->where('question_type', '!=', 'comprehension');
    }

    public function scopeOfType(Builder $query, string $type): Builder
    {
        return $query->where('question_type', $type);
    }

    public function scopeOfDifficulty(Builder $query, string $difficulty): Builder
    {
        return $query->where('difficulty', $difficulty);
    }
}
