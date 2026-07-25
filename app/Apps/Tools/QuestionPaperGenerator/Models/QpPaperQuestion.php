<?php

declare(strict_types=1);

namespace App\Apps\Tools\QuestionPaperGenerator\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class QpPaperQuestion extends Model
{
    protected $table = 'apps_qp_paper_questions';
    public $timestamps = false;

    protected $fillable = [
        'paper_id',
        'section_id',
        'question_id',
        'question_number',
        'marks_override',
        'is_or_pair',
        'or_group_id',
    ];

    protected $casts = [
        'question_number' => 'integer',
        'marks_override'  => 'decimal:1',
        'is_or_pair'      => 'boolean',
        'or_group_id'     => 'integer',
    ];

    public function paper(): BelongsTo
    {
        return $this->belongsTo(QpPaper::class, 'paper_id');
    }

    public function section(): BelongsTo
    {
        return $this->belongsTo(QpPaperSection::class, 'section_id');
    }

    public function question(): BelongsTo
    {
        return $this->belongsTo(QpQuestion::class, 'question_id');
    }

    /**
     * Get effective marks (override or question default).
     */
    public function getEffectiveMarks(): float
    {
        return (float) ($this->marks_override ?? $this->question?->marks ?? 0);
    }
}
