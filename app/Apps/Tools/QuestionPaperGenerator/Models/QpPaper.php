<?php

declare(strict_types=1);

namespace App\Apps\Tools\QuestionPaperGenerator\Models;

use App\Models\SchoolClass;
use App\Models\Subject;
use App\Models\User;
use App\Traits\BelongsToSchool;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class QpPaper extends Model
{
    use BelongsToSchool;

    protected $table = 'apps_qp_papers';

    protected $fillable = [
        'school_id',
        'title',
        'subject_id',
        'class_id',
        'exam_type',
        'total_marks',
        'duration_minutes',
        'language_mode',
        'template_id',
        'set_label',
        'instructions_en',
        'instructions_hi',
        'generated_by',
        'pdf_path',
        'answer_key_path',
    ];

    protected $casts = [
        'total_marks'      => 'integer',
        'duration_minutes' => 'integer',
    ];

    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class);
    }

    public function schoolClass(): BelongsTo
    {
        return $this->belongsTo(SchoolClass::class, 'class_id');
    }

    public function template(): BelongsTo
    {
        return $this->belongsTo(QpTemplate::class, 'template_id');
    }

    public function generator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'generated_by');
    }

    public function sections(): HasMany
    {
        return $this->hasMany(QpPaperSection::class, 'paper_id')->orderBy('sort_order');
    }

    public function paperQuestions(): HasMany
    {
        return $this->hasMany(QpPaperQuestion::class, 'paper_id')->orderBy('question_number');
    }

    /**
     * Check if the paper has been generated (PDF exists).
     */
    public function isGenerated(): bool
    {
        return !empty($this->pdf_path);
    }

    /**
     * Calculate the sum of marks from all sections.
     */
    public function calculateSectionMarks(): float
    {
        return (float) $this->sections->sum(function (QpPaperSection $section) {
            return $section->marks_per_question * $section->question_count;
        });
    }
}
