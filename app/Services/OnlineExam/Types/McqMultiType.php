<?php

declare(strict_types=1);

namespace App\Services\OnlineExam\Types;

use App\Models\QuestionBank;
use App\Services\OnlineExam\Support\GradeResult;
use App\Services\OnlineExam\Support\GradingContext;
use InvalidArgumentException;

/**
 * Multiple choice, more than one correct option.
 *
 *   content    {"choices":[…], "partial_credit": true}
 *   answer_key {"choices":["A","C"]}
 *   response   {"choices":["A","C"]}
 *
 * Partial credit uses the standard "credit for right, debit for wrong, never
 * below zero for the question" rule:
 *
 *     fraction = (correct picked - incorrect picked) / total correct
 *
 * so ticking every box scores zero rather than full marks. Getting that wrong
 * is the classic way a multi-answer question becomes free marks.
 */
class McqMultiType extends AbstractQuestionType
{
    public function key(): string
    {
        return 'mcq_multi';
    }

    public function label(): string
    {
        return 'Multiple Choice — Multiple Answers';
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
                'type'     => 'choice_ref_multi',
                'label'    => 'Correct options',
                'source'   => 'choices',
                'required' => true,
            ],
            'partial_credit' => [
                'type'    => 'boolean',
                'label'   => 'Award partial credit',
                'default' => true,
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

        $correct = $answerKey['choices'] ?? [];

        if (!is_array($correct) || $correct === []) {
            throw new InvalidArgumentException('Select at least one correct option.');
        }

        foreach ($correct as $id) {
            if (!in_array((string) $id, $ids, true)) {
                throw new InvalidArgumentException("The correct option '{$id}' is not one of the listed options.");
            }
        }

        if (count($correct) === count($ids)) {
            throw new InvalidArgumentException('Every option cannot be correct — the question would be unanswerable.');
        }
    }

    public function normalizeResponse(mixed $raw): ?array
    {
        $values = null;

        if (is_array($raw)) {
            $values = array_key_exists('choices', $raw) ? $raw['choices'] : $raw;
        } elseif ($raw !== null && $raw !== '') {
            // A single scalar is a legitimate one-box-ticked answer.
            $values = [$raw];
        }

        if (!is_array($values)) {
            return null;
        }

        $clean = [];
        foreach ($values as $value) {
            $scalar = $this->scalar($value);
            if ($scalar !== null) {
                $clean[] = $scalar;
            }
        }

        $clean = array_values(array_unique($clean));
        sort($clean); // canonical order, so stored responses compare cleanly

        return $clean === [] ? null : ['choices' => $clean];
    }

    public function studentPayload(QuestionBank $question, ?string $seed = null): array
    {
        $choices = $this->shuffleChoices($this->choices($question), $seed, (int) $question->id);

        return $this->baseStudentPayload($question) + [
            'choices'      => $choices,
            'options'      => collect($choices)->pluck('html', 'id')->all(),
            'multi_select' => true,
            // How many to pick is a legitimate part of the question, not a hint.
            'select_count' => count($this->correctIds($question)),
        ];
    }

    public function grade(QuestionBank $question, ?array $response, GradingContext $context): GradeResult
    {
        $submitted = $response['choices'] ?? null;

        if (!is_array($submitted) || $submitted === []) {
            return GradeResult::unanswered();
        }

        $correct = $this->correctIds($question);

        if ($correct === []) {
            // A question with no key cannot be auto-graded; escalate rather
            // than scoring every student zero on it.
            return GradeResult::pendingReview(['reason' => 'missing_answer_key']);
        }

        $submitted = array_map('strval', $submitted);
        $hits   = count(array_intersect($submitted, $correct));
        $misses = count(array_diff($submitted, $correct));

        $breakdown = [
            'submitted' => $submitted,
            'hits'      => $hits,
            'misses'    => $misses,
        ];

        if ($misses === 0 && $hits === count($correct)) {
            return GradeResult::correct($context->marks, $breakdown);
        }

        $partialAllowed = $context->partialCreditEnabled
            && (($question->content['partial_credit'] ?? true) !== false);

        if (!$partialAllowed) {
            return GradeResult::incorrect($context->penalty(), $breakdown);
        }

        $fraction = ($hits - $misses) / max(1, count($correct));

        if ($fraction <= 0) {
            return GradeResult::incorrect($context->penalty(), $breakdown);
        }

        return GradeResult::partial($context->partialMarks($fraction), $breakdown);
    }

    public function reviewPayload(QuestionBank $question, ?array $response): array
    {
        return [
            'question_id'       => $question->id,
            'question_type'     => $this->key(),
            'question'          => $question->question,
            'choices'           => $this->choices($question),
            'submitted_choices' => $response['choices'] ?? [],
            'correct_choices'   => $this->correctIds($question),
            'solution_html'     => $question->solution_html,
        ];
    }

    /** @return array<int, string> */
    private function correctIds(QuestionBank $question): array
    {
        $key = $question->answer_key;
        $ids = is_array($key) ? ($key['choices'] ?? []) : [];

        return is_array($ids) ? array_values(array_map('strval', $ids)) : [];
    }
}
