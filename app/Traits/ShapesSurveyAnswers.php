<?php

namespace App\Traits;

use App\Enums\Survey\QuestionType;
use App\Models\Survey\Survey;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;

/**
 * Shared answer validation + shaping for the survey respond flows (authenticated
 * and public). Validates required questions and maps each submitted value to the
 * correct survey_answers column, returning [question_id => column-payload].
 */
trait ShapesSurveyAnswers
{
    /**
     * @return array<int, array<string, mixed>>
     * @throws ValidationException
     */
    protected function validateAndShapeAnswers(Request $request, Survey $survey): array
    {
        $input = (array) $request->input('answers', []);
        $out = [];
        $errors = [];

        foreach ($survey->questions as $question) {
            if (!$question->type->isAnswerable()) {
                continue;
            }

            $raw = $input[$question->id] ?? null;
            $empty = $raw === null || $raw === '' || (is_array($raw) && count($raw) === 0);

            if ($empty) {
                if ($question->is_required) {
                    $errors["answers.{$question->id}"] = 'This question is required.';
                }
                continue;
            }

            $out[$question->id] = $this->shapeSurveyAnswer($question->type, $raw);
        }

        if ($errors) {
            throw ValidationException::withMessages($errors);
        }

        return $out;
    }

    /** @return array<string, mixed> */
    private function shapeSurveyAnswer(QuestionType $type, $raw): array
    {
        return match ($type) {
            QuestionType::Rating => ['rating_value' => (int) $raw],
            QuestionType::YesNo  => ['rating_value' => ($raw === 'yes' || $raw === '1') ? 1 : 0],
            QuestionType::MultiChoice => ['option_ids' => array_values((array) $raw)],
            QuestionType::SingleChoice, QuestionType::Dropdown => ['option_ids' => [(string) $raw]],
            QuestionType::Date   => ['date_value' => Carbon::parse($raw)->toDateString()],
            default              => ['text_value' => (string) $raw], // short_text / long_text
        };
    }
}
