<?php

namespace App\Models\Survey;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * One submission. For an anonymous survey both respondent_id AND invitation_id
 * are left NULL, so the answers can never be joined back to a person — the
 * invitation is still marked responded_at separately for dedupe.
 */
class SurveyResponse extends Model
{
    use HasFactory;

    protected $fillable = [
        'survey_id', 'invitation_id', 'respondent_id', 'cycle_key',
        'submitted_at', 'meta',
    ];

    protected $casts = [
        'submitted_at' => 'datetime',
        'meta'         => 'array',
    ];

    public function survey(): BelongsTo
    {
        return $this->belongsTo(Survey::class);
    }

    public function invitation(): BelongsTo
    {
        return $this->belongsTo(SurveyInvitation::class);
    }

    public function respondent(): BelongsTo
    {
        return $this->belongsTo(User::class, 'respondent_id');
    }

    public function answers(): HasMany
    {
        return $this->hasMany(SurveyAnswer::class, 'response_id');
    }

    public function feedbackActions(): HasMany
    {
        return $this->hasMany(FeedbackAction::class, 'response_id');
    }

    /**
     * Human-readable value this response gave for a question, for the triage /
     * responses view. Reads the already-loaded answers relation; returns null
     * when the question was skipped.
     */
    public function displayAnswer(SurveyQuestion $question): ?string
    {
        $answer = $this->answers->firstWhere('question_id', $question->id);
        if (!$answer) {
            return null;
        }

        return match ($question->type) {
            \App\Enums\Survey\QuestionType::Rating => (string) $answer->rating_value,
            \App\Enums\Survey\QuestionType::YesNo  => ((int) $answer->rating_value === 1) ? 'Yes' : 'No',
            \App\Enums\Survey\QuestionType::Date   => optional($answer->date_value)->toDateString(),
            \App\Enums\Survey\QuestionType::SingleChoice,
            \App\Enums\Survey\QuestionType::Dropdown,
            \App\Enums\Survey\QuestionType::MultiChoice => $this->labelsFor($question, (array) $answer->option_ids),
            default => $answer->text_value,
        };
    }

    /** Map stored option ids back to their labels for display. */
    private function labelsFor(SurveyQuestion $question, array $optionIds): string
    {
        $map = collect($question->choices())->pluck('label', 'id');

        return collect($optionIds)
            ->map(fn ($id) => $map[$id] ?? $id)
            ->filter()
            ->join(', ');
    }
}
