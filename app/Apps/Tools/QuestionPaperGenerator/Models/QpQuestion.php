<?php

declare(strict_types=1);

namespace App\Apps\Tools\QuestionPaperGenerator\Models;

use App\Models\SchoolClass;
use App\Models\Subject;
use App\Models\User;
use App\Traits\BelongsToSchool;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int         $id
 * @property int         $school_id
 * @property int         $subject_id
 * @property int         $class_id
 * @property string|null $chapter
 * @property string      $question_type
 * @property string|null $question_text_en
 * @property string|null $question_text_hi
 * @property float       $marks
 * @property string      $difficulty
 * @property string|null $bloom_level
 * @property string|null $image_path
 * @property bool        $is_active
 * @property int|null    $created_by
 */
class QpQuestion extends Model
{
    use BelongsToSchool;

    protected $table = 'apps_qp_questions';

    protected $fillable = [
        'school_id',
        'subject_id',
        'class_id',
        'chapter',
        'question_type',
        'question_text_en',
        'question_text_hi',
        'marks',
        'difficulty',
        'bloom_level',
        'image_path',
        'is_active',
        'created_by',
        'source_question_bank_id',
        'answer_key_text',
    ];

    /** @var array<string, string> */
    protected $casts = [
        'marks'     => 'decimal:1',
        'is_active' => 'boolean',
    ];

    /* ── Relationships ──────────────────────────────────────────── */

    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class);
    }

    public function schoolClass(): BelongsTo
    {
        return $this->belongsTo(SchoolClass::class, 'class_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function options(): HasMany
    {
        return $this->hasMany(QpOption::class, 'question_id')->orderBy('sort_order');
    }

    /* ── Scopes ─────────────────────────────────────────────────── */

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopeOfType(Builder $query, string $type): Builder
    {
        return $query->where('question_type', $type);
    }

    public function scopeOfDifficulty(Builder $query, string $difficulty): Builder
    {
        return $query->where('difficulty', $difficulty);
    }

    public function scopeForClass(Builder $query, int $classId): Builder
    {
        return $query->where('class_id', $classId);
    }

    public function scopeForSubject(Builder $query, int $subjectId): Builder
    {
        return $query->where('subject_id', $subjectId);
    }

    public function scopeForChapter(Builder $query, string $chapter): Builder
    {
        return $query->where('chapter', $chapter);
    }

    /* ── Helpers ─────────────────────────────────────────────────── */

    /**
     * Does this question type require options (MCQ, True/False, Match)?
     */
    public function hasOptions(): bool
    {
        return in_array($this->question_type, ['mcq', 'true_false', 'match_column'], true);
    }

    /**
     * Get correct option(s) for MCQ/True-False.
     */
    public function getCorrectOptions(): \Illuminate\Support\Collection
    {
        return $this->options->where('is_correct', true);
    }

    /**
     * The English question text ready to drop into a PDF template.
     *
     * Questions typed in QPG (or imported from Excel) are plain text and want
     * their line breaks preserved + special chars escaped. Questions copied from
     * the Online Exam bank are Summernote HTML (formatting, inline images) and
     * must render as-is. This picks the right treatment per question.
     *
     * PDF-only: rendered through DomPDF, which does not execute scripts. Do NOT
     * echo this raw into a browser view — the on-screen preview strip_tags()s
     * instead.
     */
    public function renderedTextEn(): string
    {
        return self::renderRich($this->question_text_en);
    }

    /** @see renderedTextEn() — shared plain-vs-HTML decision. */
    public static function renderRich(?string $text): string
    {
        $text = (string) $text;

        if ($text === '') {
            return '';
        }

        // Contains a tag → treat as rich HTML from an editor; otherwise plain
        // text that needs escaping and its newlines turned into <br>.
        return preg_match('/<[a-z!\/][\s\S]*>/i', $text) === 1
            ? $text
            : nl2br(e($text));
    }
}
