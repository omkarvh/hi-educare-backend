<?php

namespace App\Models\Survey;

use App\Enums\Survey\QuestionType;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * One question in a survey. Reached only via its (school-scoped) survey, so it
 * carries no school_id of its own. `options` holds the choice list (each item
 * {id, label}) for choice types, or {min, max, min_label, max_label} for rating.
 */
class SurveyQuestion extends Model
{
    use HasFactory;

    protected $fillable = [
        'survey_id', 'order', 'type', 'prompt', 'help_text',
        'is_required', 'options', 'settings',
    ];

    protected $casts = [
        'type'        => QuestionType::class,
        'is_required' => 'boolean',
        'options'     => 'array',
        'settings'    => 'array',
    ];

    public function survey(): BelongsTo
    {
        return $this->belongsTo(Survey::class);
    }

    public function answers(): HasMany
    {
        return $this->hasMany(SurveyAnswer::class, 'question_id');
    }

    /** @return array<int, array{id: string, label: string}> */
    public function choices(): array
    {
        return is_array($this->options['choices'] ?? null) ? $this->options['choices'] : [];
    }

    public function scaleMin(): int
    {
        return (int) ($this->options['min'] ?? 1);
    }

    public function scaleMax(): int
    {
        return (int) ($this->options['max'] ?? 5);
    }
}
