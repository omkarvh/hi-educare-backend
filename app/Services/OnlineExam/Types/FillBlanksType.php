<?php

declare(strict_types=1);

namespace App\Services\OnlineExam\Types;

use App\Models\QuestionBank;
use App\Services\OnlineExam\Support\GradeResult;
use App\Services\OnlineExam\Support\GradingContext;
use InvalidArgumentException;

/**
 * Fill in the blanks.
 *
 *   content    {"template":"The capital of {{1}} is {{2}}.",
 *               "blanks":[{"n":1,"width":10},{"n":2,"width":14}]}
 *   answer_key {"blanks":{"1":["France"],"2":["Paris","Paris City"]},
 *               "ignore_case":true,"trim":true}
 *   response   {"blanks":{"1":"France","2":"paris"}}
 *
 * Each blank carries a LIST of accepted answers, not one string — "colour" and
 * "color", "H2O" and "water". A single-answer blank is the special case where
 * that list has one entry, and modelling it the other way round means every
 * synonym becomes a support ticket.
 */
class FillBlanksType extends AbstractQuestionType
{
    /** Matches {{1}} and [[1]] — the second form for authors pasting from Word. */
    private const PLACEHOLDER = '/\{\{\s*(\d+)\s*\}\}|\[\[\s*(\d+)\s*\]\]/';

    public function key(): string
    {
        return 'fill_blanks';
    }

    public function label(): string
    {
        return 'Fill in the Blanks';
    }

    public function schema(): array
    {
        return [
            'template' => [
                'type'     => 'text',
                'label'    => 'Sentence with blanks',
                'required' => true,
                'help'     => 'Mark each blank as {{1}}, {{2}} … in the order they should be answered.',
            ],
            'answer' => [
                'type'     => 'blank_answers',
                'label'    => 'Accepted answers per blank',
                'source'   => 'template',
                'required' => true,
                'help'     => 'Several accepted spellings per blank, comma-separated.',
            ],
            'ignore_case' => ['type' => 'boolean', 'label' => 'Ignore capitalisation', 'default' => true],
            'trim'        => ['type' => 'boolean', 'label' => 'Ignore leading/trailing spaces', 'default' => true],
            'importer_columns' => ['blanks'],
        ];
    }

    public function validateDefinition(array $content, array $answerKey): void
    {
        $template = (string) ($content['template'] ?? '');
        $numbers = $this->placeholderNumbers($template);

        if ($numbers === []) {
            throw new InvalidArgumentException('The sentence has no blanks — mark them as {{1}}, {{2}} and so on.');
        }

        $blanks = $answerKey['blanks'] ?? [];

        if (!is_array($blanks)) {
            throw new InvalidArgumentException('Provide the accepted answers for each blank.');
        }

        foreach ($numbers as $n) {
            $accepted = $blanks[(string) $n] ?? $blanks[$n] ?? null;

            if (!is_array($accepted) || $accepted === []) {
                throw new InvalidArgumentException("Blank {{{$n}}} has no accepted answer.");
            }

            foreach ($accepted as $value) {
                if (trim((string) $value) === '') {
                    throw new InvalidArgumentException("Blank {{{$n}}} has an empty accepted answer.");
                }
            }
        }
    }

    public function normalizeResponse(mixed $raw): ?array
    {
        $blanks = is_array($raw) ? ($raw['blanks'] ?? $raw) : null;

        if (!is_array($blanks)) {
            return null;
        }

        $clean = [];
        foreach ($blanks as $n => $value) {
            $scalar = $this->scalar($value);
            if ($scalar !== null) {
                $clean[(string) $n] = $scalar;
            }
        }

        ksort($clean, SORT_NATURAL);

        return $clean === [] ? null : ['blanks' => $clean];
    }

    public function studentPayload(QuestionBank $question, ?string $seed = null): array
    {
        $content = is_array($question->content) ? $question->content : [];
        $template = (string) ($content['template'] ?? '');
        $numbers = $this->placeholderNumbers($template);

        $widths = [];
        foreach ((array) ($content['blanks'] ?? []) as $blank) {
            if (is_array($blank) && isset($blank['n'])) {
                $widths[(string) $blank['n']] = (int) ($blank['width'] ?? 12);
            }
        }

        return $this->baseStudentPayload($question) + [
            'template' => $template,
            'blanks'   => array_map(
                static fn ($n) => ['n' => (string) $n, 'width' => $widths[(string) $n] ?? 12],
                $numbers
            ),
        ];
    }

    public function grade(QuestionBank $question, ?array $response, GradingContext $context): GradeResult
    {
        $submitted = $response['blanks'] ?? null;

        if (!is_array($submitted) || $submitted === []) {
            return GradeResult::unanswered();
        }

        $key = is_array($question->answer_key) ? $question->answer_key : [];
        $accepted = $key['blanks'] ?? [];

        if (!is_array($accepted) || $accepted === []) {
            return GradeResult::pendingReview(['reason' => 'missing_answer_key']);
        }

        $ignoreCase = (bool) ($key['ignore_case'] ?? config('online_exam.grading.short_answer_ignore_case', true));
        $trim = (bool) ($key['trim'] ?? config('online_exam.grading.short_answer_trim', true));

        $hits = 0;
        $detail = [];

        foreach ($accepted as $n => $options) {
            $given = $submitted[(string) $n] ?? null;
            $ok = $given !== null && $this->matches((string) $given, (array) $options, $ignoreCase, $trim);

            $detail[(string) $n] = ['given' => $given, 'correct' => $ok];

            if ($ok) {
                $hits++;
            }
        }

        $total = count($accepted);
        $breakdown = ['blanks' => $detail, 'hits' => $hits, 'total' => $total];

        if ($hits === $total) {
            return GradeResult::correct($context->marks, $breakdown);
        }

        $partialAllowed = $context->partialCreditEnabled
            && config('online_exam.grading.fill_blanks_partial', true);

        if ($hits === 0 || !$partialAllowed) {
            return GradeResult::incorrect($hits === 0 ? $context->penalty() : 0.0, $breakdown);
        }

        return GradeResult::partial($context->partialMarks($hits / max(1, $total)), $breakdown);
    }

    public function reviewPayload(QuestionBank $question, ?array $response): array
    {
        $content = is_array($question->content) ? $question->content : [];

        return [
            'question_id'      => $question->id,
            'question_type'    => $this->key(),
            'question'         => $question->question,
            'template'         => (string) ($content['template'] ?? ''),
            'submitted_blanks' => $response['blanks'] ?? [],
            'accepted_blanks'  => $question->answer_key['blanks'] ?? [],
            'solution_html'    => $question->solution_html,
        ];
    }

    /**
     * @param array<int, mixed> $options
     */
    private function matches(string $given, array $options, bool $ignoreCase, bool $trim): bool
    {
        $normalize = static function (string $value) use ($ignoreCase, $trim): string {
            // Collapse internal whitespace regardless — a double space between
            // words is never the thing being assessed.
            $value = preg_replace('/\s+/', ' ', $value);
            $value = $trim ? trim($value) : $value;

            return $ignoreCase ? mb_strtolower($value) : $value;
        };

        $needle = $normalize($given);

        foreach ($options as $option) {
            if ($normalize((string) $option) === $needle) {
                return true;
            }
        }

        return false;
    }

    /** @return array<int, int> the blank numbers, in order of first appearance */
    private function placeholderNumbers(string $template): array
    {
        if (!preg_match_all(self::PLACEHOLDER, $template, $matches, PREG_SET_ORDER)) {
            return [];
        }

        $numbers = [];
        foreach ($matches as $match) {
            $n = (int) ($match[1] !== '' ? $match[1] : ($match[2] ?? 0));
            if ($n > 0 && !in_array($n, $numbers, true)) {
                $numbers[] = $n;
            }
        }

        return $numbers;
    }
}
