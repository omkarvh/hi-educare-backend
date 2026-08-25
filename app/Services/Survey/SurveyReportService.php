<?php

namespace App\Services\Survey;

use App\Enums\Survey\QuestionType;
use App\Models\Survey\Survey;
use App\Models\Survey\SurveyAnswer;
use App\Models\Survey\SurveyQuestion;
use Illuminate\Support\Collection;

/**
 * Builds the aggregate a survey's report renders — per question, from the
 * normalised survey_answers rows. Output is a plain array so it can be shown
 * live OR frozen into a survey_report_snapshots.payload and re-rendered later.
 *
 * Aggregation never exposes who answered, so it is safe for anonymous surveys.
 */
class SurveyReportService
{
    /** @return array<string, mixed> */
    public function build(Survey $survey): array
    {
        $survey->loadMissing('questions');

        $responseIds = $survey->responses()->pluck('id');
        $byQuestion = SurveyAnswer::whereIn('response_id', $responseIds)
            ->get()
            ->groupBy('question_id');

        $questions = [];
        foreach ($survey->questions as $question) {
            if (!$question->type->isAnswerable()) {
                continue;
            }
            $questions[] = $this->aggregate($question, $byQuestion->get($question->id, collect()));
        }

        $invited = $survey->invitations()->count();
        $responded = $responseIds->count();

        return [
            'title'          => $survey->title,
            'invited_count'  => $invited,
            'response_count' => $responded,
            'response_rate'  => $invited ? round($responded / $invited * 100) : null,
            'questions'      => $questions,
            'trend'          => $this->trend($survey),
            'generated_at'   => now()->toIso8601String(),
        ];
    }

    /**
     * Cross-cycle trend for recurring feedback forms: how the headline rating
     * questions (and response volume) have moved from one cycle to the next.
     * Returns null unless the survey recurs AND has at least two answered cycles,
     * so one-off surveys never render an empty trend block.
     *
     * The data is already captured — responses carry cycle_key — so this only
     * re-aggregates the normalised answers grouped by that key.
     *
     * @return array<string, mixed>|null
     */
    private function trend(Survey $survey): ?array
    {
        if (empty($survey->recurrence)) {
            return null;
        }

        // Responses per cycle (drop the null bucket — a pre-recurrence response).
        $counts = $survey->responses()
            ->selectRaw('cycle_key, COUNT(*) as n')
            ->whereNotNull('cycle_key')
            ->groupBy('cycle_key')
            ->pluck('n', 'cycle_key');

        $cycles = $counts->keys()->sort()->values();
        if ($cycles->count() < 2) {
            return null; // nothing to compare yet
        }

        $questions = [];
        foreach ($survey->questions as $question) {
            if ($question->type !== QuestionType::Rating) {
                continue;
            }

            $avgByCycle = SurveyAnswer::query()
                ->join('survey_responses', 'survey_responses.id', '=', 'survey_answers.response_id')
                ->where('survey_responses.survey_id', $survey->id)
                ->where('survey_answers.question_id', $question->id)
                ->whereNotNull('survey_responses.cycle_key')
                ->whereNotNull('survey_answers.rating_value')
                ->groupBy('survey_responses.cycle_key')
                ->selectRaw('survey_responses.cycle_key as cycle_key, AVG(survey_answers.rating_value) as avg_rating')
                ->pluck('avg_rating', 'cycle_key');

            $questions[] = [
                'prompt'    => $question->prompt,
                'scale_min' => $question->scaleMin(),
                'scale_max' => $question->scaleMax(),
                'averages'  => $cycles->map(
                    fn ($c) => isset($avgByCycle[$c]) ? round((float) $avgByCycle[$c], 2) : null
                )->all(),
            ];
        }

        return [
            'cycles'          => $cycles->all(),
            'response_counts' => $cycles->map(fn ($c) => (int) $counts->get($c, 0))->all(),
            'questions'       => $questions,
        ];
    }

    /**
     * @param  Collection<int, SurveyAnswer>  $answers
     * @return array<string, mixed>
     */
    private function aggregate(SurveyQuestion $question, Collection $answers): array
    {
        $base = [
            'id'         => $question->id,
            'prompt'     => $question->prompt,
            'type'       => $question->type->value,
            'type_label' => $question->type->label(),
            'answered'   => $answers->count(),
        ];

        return match ($question->type) {
            QuestionType::Rating      => $base + $this->ratingStats($question, $answers),
            QuestionType::YesNo       => $base + $this->yesNoStats($answers),
            QuestionType::SingleChoice,
            QuestionType::Dropdown,
            QuestionType::MultiChoice => $base + $this->choiceStats($question, $answers),
            QuestionType::Date        => $base + ['values' => $answers->pluck('date_value')
                                                    ->filter()->map->toDateString()->values()->all()],
            default                   => $base + ['texts' => $answers->pluck('text_value')
                                                    ->filter()->take(500)->values()->all()], // short/long text
        };
    }

    /**
     * @param  Collection<int, SurveyAnswer>  $answers
     * @return array<string, mixed>
     */
    private function ratingStats(SurveyQuestion $question, Collection $answers): array
    {
        $values = $answers->pluck('rating_value')->filter(fn ($v) => $v !== null);
        $min = $question->scaleMin();
        $max = $question->scaleMax();

        $distribution = [];
        for ($i = $min; $i <= $max; $i++) {
            $count = $values->filter(fn ($v) => (int) $v === $i)->count();
            $distribution[] = [
                'label' => (string) $i,
                'count' => $count,
                'pct'   => $values->count() ? round($count / $values->count() * 100) : 0,
            ];
        }

        $stats = [
            'average'      => $values->count() ? round($values->avg(), 2) : null,
            'scale_min'    => $min,
            'scale_max'    => $max,
            'distribution' => $distribution,
        ];

        // NPS only makes sense on a 0–10 scale.
        if ($min === 0 && $max === 10 && $values->count()) {
            $promoters  = $values->filter(fn ($v) => $v >= 9)->count();
            $detractors = $values->filter(fn ($v) => $v <= 6)->count();
            $stats['nps'] = round(($promoters - $detractors) / $values->count() * 100);
        }

        return $stats;
    }

    /**
     * @param  Collection<int, SurveyAnswer>  $answers
     * @return array<string, mixed>
     */
    private function yesNoStats(Collection $answers): array
    {
        $total = $answers->count();
        $yes = $answers->filter(fn ($a) => (int) $a->rating_value === 1)->count();
        $no = $total - $yes;

        return [
            'distribution' => [
                ['label' => 'Yes', 'count' => $yes, 'pct' => $total ? round($yes / $total * 100) : 0],
                ['label' => 'No',  'count' => $no,  'pct' => $total ? round($no / $total * 100) : 0],
            ],
        ];
    }

    /**
     * @param  Collection<int, SurveyAnswer>  $answers
     * @return array<string, mixed>
     */
    private function choiceStats(SurveyQuestion $question, Collection $answers): array
    {
        // Tally every selected option id (multi-choice answers hold several).
        $tally = [];
        foreach ($answers as $answer) {
            foreach ((array) $answer->option_ids as $id) {
                $tally[$id] = ($tally[$id] ?? 0) + 1;
            }
        }

        $totalSelections = array_sum($tally);
        $distribution = [];
        foreach ($question->choices() as $choice) {
            $count = $tally[$choice['id']] ?? 0;
            $distribution[] = [
                'label' => $choice['label'],
                'count' => $count,
                'pct'   => $totalSelections ? round($count / $totalSelections * 100) : 0,
            ];
        }

        return ['distribution' => $distribution];
    }
}
