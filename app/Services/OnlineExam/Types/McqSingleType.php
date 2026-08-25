<?php

declare(strict_types=1);

namespace App\Services\OnlineExam\Types;

use App\Models\QuestionBank;
use App\Services\OnlineExam\Support\GradeResult;
use App\Services\OnlineExam\Support\GradingContext;
use InvalidArgumentException;

/**
 * Multiple choice, exactly one correct option — the only shape the module
 * supported before this upgrade, and still the overwhelming majority of rows.
 *
 * Its choice ids are the legacy option keys ('A'…'D') for existing questions,
 * which is what lets every historical online_exam_answers.submitted_answer
 * value keep grading correctly against the new answer_key.
 *
 *   content    {"choices":[{"id":"A","html":"…"}, …]}
 *   answer_key {"choice":"A"}
 *   response   {"choice":"A"}
 */
class McqSingleType extends AbstractQuestionType
{
    public function key(): string
    {
        return 'mcq_single';
    }

    public function label(): string
    {
        return 'Multiple Choice — Single Answer';
    }

    public function schema(): array
    {
        return [
            'choices' => [
                'type'     => 'repeater',
                'label'    => 'Options',
                'min'      => 2,
                'max'      => 10,
                'rich'     => true,
                'required' => true,
            ],
            'answer' => [
                'type'     => 'choice_ref',
                'label'    => 'Correct option',
                'source'   => 'choices',
                'required' => true,
            ],
            'importer_columns' => ['choices', 'answer'],
        ];
    }

    public function validateDefinition(array $content, array $answerKey): void
    {
        $ids = array_map(
            static fn ($c) => (string) ($c['id'] ?? ''),
            is_array($content['choices'] ?? null) ? $content['choices'] : []
        );
        $ids = array_values(array_filter($ids, static fn ($id) => $id !== ''));

        if (count($ids) < 2) {
            throw new InvalidArgumentException('A multiple-choice question needs at least two options.');
        }

        if (count($ids) !== count(array_unique($ids))) {
            throw new InvalidArgumentException('Option identifiers must be unique.');
        }

        $correct = (string) ($answerKey['choice'] ?? '');

        if ($correct === '') {
            throw new InvalidArgumentException('Select which option is correct.');
        }

        if (!in_array($correct, $ids, true)) {
            throw new InvalidArgumentException("The correct option '{$correct}' is not one of the listed options.");
        }
    }

    public function normalizeResponse(mixed $raw): ?array
    {
        // Structured shape from the new player.
        if (is_array($raw)) {
            $choice = $this->scalar($raw['choice'] ?? null);

            return $choice === null ? null : ['choice' => $choice];
        }

        // Legacy scalar ("A") — still sent by in-flight attempts and older app
        // builds, so it must keep working for the whole transition.
        $choice = $this->scalar($raw);

        return $choice === null ? null : ['choice' => $choice];
    }

    public function studentPayload(QuestionBank $question, ?string $seed = null): array
    {
        $choices = $this->shuffleChoices($this->choices($question), $seed, (int) $question->id);

        return $this->baseStudentPayload($question) + [
            'choices' => $choices,
            // Legacy key/value map, so the current Blade player and the shipped
            // Flutter build (which both expect `options`) keep rendering
            // untouched until P3/P5 replace them.
            'options' => collect($choices)->pluck('html', 'id')->all(),
        ];
    }

    public function grade(QuestionBank $question, ?array $response, GradingContext $context): GradeResult
    {
        $submitted = $response['choice'] ?? null;

        if ($submitted === null || $submitted === '') {
            return GradeResult::unanswered();
        }

        $correct = (string) (($question->answer_key['choice'] ?? null) ?? $question->correct_answer);

        // Strict comparison: the legacy controllers used == , which meant a
        // submitted "0" matched a correct answer of "" and vice versa.
        if ((string) $submitted === $correct) {
            return GradeResult::correct($context->marks, ['choice' => $submitted]);
        }

        return GradeResult::incorrect($context->penalty(), ['choice' => $submitted]);
    }

    public function reviewPayload(QuestionBank $question, ?array $response): array
    {
        return [
            'question_id'         => $question->id,
            'question_type'       => $this->key(),
            'question'            => $question->question,
            'choices'             => $this->choices($question),
            'submitted_choice'    => $response['choice'] ?? null,
            'correct_choice'      => ($question->answer_key['choice'] ?? null) ?? $question->correct_answer,
            'solution_html'       => $question->solution_html,
        ];
    }
}
