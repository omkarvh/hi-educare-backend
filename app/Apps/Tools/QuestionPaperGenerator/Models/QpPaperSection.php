<?php

declare(strict_types=1);

namespace App\Apps\Tools\QuestionPaperGenerator\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class QpPaperSection extends Model
{
    protected $table = 'apps_qp_paper_sections';
    public $timestamps = false;

    protected $fillable = [
        'paper_id',
        'section_label',
        'section_title_en',
        'section_title_hi',
        'question_type',
        'marks_per_question',
        'question_count',
        'instructions_en',
        'instructions_hi',
        'sort_order',
    ];

    protected $casts = [
        'marks_per_question' => 'decimal:1',
        'question_count'     => 'integer',
        'sort_order'         => 'integer',
    ];

    public function paper(): BelongsTo
    {
        return $this->belongsTo(QpPaper::class, 'paper_id');
    }

    public function paperQuestions(): HasMany
    {
        return $this->hasMany(QpPaperQuestion::class, 'section_id')->orderBy('question_number');
    }

    /**
     * Total marks for this section.
     */
    public function getTotalMarks(): float
    {
        return (float) ($this->marks_per_question * $this->question_count);
    }
}
