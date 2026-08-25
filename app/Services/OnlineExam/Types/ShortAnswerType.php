<?php

declare(strict_types=1);

namespace App\Services\OnlineExam\Types;

use App\Models\QuestionBank;
use App\Services\OnlineExam\Support\GradeResult;
use App\Services\OnlineExam\Support\GradingContext;
use InvalidArgumentException;

/**
 * Short answer — a word or a phrase.
 *
 *   content    {"max_length":200,"placeholder":"…"}
 *   answer_key {"accepted":["Newton","Isaac Newton"],"ignore_case":true}
 *   response   {"text":"isaac newton"}
 *
 * Two modes, decided by whether the author supplied an accepted list:
 *
 *  - list present → auto-graded on exact (normalised) match
 *  - list absent  → routed to the manual grading queue
 *
 * That fallback is deliberate. Scoring an ungraded short answer as *wrong*
 * would be the worst possible default: silent, invisible, and always against
 * the student. Sending it to a human is the only honest behaviour.
 */
class ShortAnswerType extends AbstractQuestionType
{
    public function key(): string
    {
        return 'short_answer';
    }

    public function label(): string
    {
        return 'Short Answer';
    }

    public function isAutoGradable(): bool
    {
        // True only per-question, decided in grade(). At the type level this
        // reports false so the UI warns the author that a paper containing one
        // may not score instantly.
        return false;
    }

    public function schema(): array
    {
        return [
            'answer' => [
                'type'     => 'string_list',
                'label'    => 'Accepted answers',
                'required' => false,
                'help'     => 'Leave empty to grade this question by hand. Add every spelling you would accept.',
            ],
            'max_length'  => ['type' => 'number', 'label' => 'Maximum characters', 'default' => 200],
            'ignore_case' => ['type' => 'boolean', 'label' => 'Ignore capitalisation', 'default' => true],
            'importer_columns' => ['accepted'],
        ];
    }

    public function validateDefinition(array $content, array $answerKey): void
    {
        $accepted = $answerKey['accepted'] ?? [];

        if ($accepted !== [] && !is_array($accepted)) {
            throw new InvalidArgumentException('Accepted answers must be a list.');
        }

        foreach ((array) $accepted as $value) {
            if (trim((string) $value) === '') {
                throw new InvalidArgumentException('Accepted answers cannot contain an empty entry.');
            }
        }
    }

    public function normalizeResponse(mixed $raw): ?array
    {
        $text = is_array($raw) ? ($raw['text'] ?? null) : $raw;
        $text = $this->scalar($text);

        return $text === null ? null : ['text' => $text];
    }

    public function studentPayload(QuestionBank $question, ?string $seed = null): array
    {
        $content = is_array($question->content) ? $question->content : [];

        return $this->baseStudentPayload($question) + [
            'input'       => 'text',
            'max_length'  => (int) ($content['max_length'] ?? 200),
            'placeholder' => (string) ($content['placeholder'] ?? ''),
        ];
    }

    public function grade(QuestionBank $question, ?array $response, GradingContext $context): GradeResult
    {
        $text = $response['text'] ?? null;

        if ($text === null || trim((string) $text) === '') {
            return GradeResult::unanswered();
        }

        $key = is_array($question->answer_key) ? $question->answer_key : [];
        $accepted = $key['accepted'] ?? [];

        if (!is_array($accepted) || $accepted === []) {
            return GradeResult::pendingReview(['reason' => 'needs_human', 'text' => $text]);
        }

        $ignoreCase = (bool) ($key['ignore_case'] ?? config('online_exam.grading.short_answer_ignore_case', true));
        $trim = (bool) ($key['trim'] ?? config('online_exam.grading.short_answer_trim', true));

        $normalize = static function (string $value) use ($ignoreCase, $trim): string {
            $value = preg_replace('/\s+/', ' ', $value);
            $value = $trim ? trim($value) : $value;

            return $ignoreCase ? mb_strtolower($value) : $value;
        };

        $needle = $normalize((string) $text);

        foreach ($accepted as $option) {
            if ($normalize((string) $option) === $needle) {
                return GradeResult::correct($context->marks, ['text' => $text]);
            }
        }

        return GradeResult::incorrect($context->penalty(), ['text' => $text]);
    }

    public function reviewPayload(QuestionBank $question, ?array $response): array
    {
        return [
            'question_id'      => $question->id,
            'question_type'    => $this->key(),
            'question'         => $question->question,
            'submitted_text'   => $response['text'] ?? null,
            'accepted_answers' => $question->answer_key['accepted'] ?? [],
            'solution_html'    => $question->solution_html,
        ];
    }
}
