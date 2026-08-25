<?php

declare(strict_types=1);

namespace App\Services\OnlineExam\Types;

use App\Models\QuestionBank;
use App\Services\OnlineExam\Support\GradeResult;
use App\Services\OnlineExam\Support\GradingContext;
use InvalidArgumentException;

/**
 * Match the following.
 *
 *   content    {"left":[{"id":"l1","html":"…"}],
 *               "right":[{"id":"r1","html":"…"}],
 *               "distractors":["r9"]}
 *   answer_key {"pairs":{"l1":"r3","l2":"r1"}}
 *   response   {"pairs":{"l1":"r3"}}
 *
 * `distractors` are right-hand entries that match nothing. They are what stops
 * the last pair being free: with equal-length columns, a student who knows
 * n-1 answers gets the nth by elimination.
 *
 * The right column is shuffled per attempt; the left column is not, so the
 * question reads the same way every time.
 */
class MatchFollowingType extends AbstractQuestionType
{
    public function key(): string
    {
        return 'match_following';
    }

    public function label(): string
    {
        return 'Match the Following';
    }

    public function schema(): array
    {
        return [
            'left' => [
                'type'     => 'repeater',
                'label'    => 'Left column (prompts)',
                'min'      => 2,
                'rich'     => true,
                'required' => true,
            ],
            'right' => [
                'type'     => 'repeater',
                'label'    => 'Right column (matches)',
                'min'      => 2,
                'rich'     => true,
                'required' => true,
            ],
            'answer' => [
                'type'     => 'pair_map',
                'label'    => 'Correct pairing',
                'left'     => 'left',
                'right'    => 'right',
                'required' => true,
            ],
            'distractors' => [
                'type'  => 'choice_ref_multi',
                'label' => 'Right-column entries that match nothing',
                'source' => 'right',
                'help'  => 'Recommended — without one, the final pair can be got by elimination.',
            ],
            'importer_columns' => ['pairs'],
        ];
    }

    public function validateDefinition(array $content, array $answerKey): void
    {
        $leftIds = $this->idsOf($content['left'] ?? []);
        $rightIds = $this->idsOf($content['right'] ?? []);

        if (count($leftIds) < 2 || count($rightIds) < 2) {
            throw new InvalidArgumentException('A matching question needs at least two entries on each side.');
        }

        $pairs = $answerKey['pairs'] ?? [];

        if (!is_array($pairs) || $pairs === []) {
            throw new InvalidArgumentException('Define the correct pairing.');
        }

        foreach ($pairs as $left => $right) {
            if (!in_array((string) $left, $leftIds, true)) {
                throw new InvalidArgumentException("Pairing refers to an unknown left entry '{$left}'.");
            }

            if (!in_array((string) $right, $rightIds, true)) {
                throw new InvalidArgumentException("Pairing refers to an unknown right entry '{$right}'.");
            }
        }

        foreach ($leftIds as $id) {
            if (!array_key_exists($id, $pairs)) {
                throw new InvalidArgumentException("Left entry '{$id}' has no match assigned.");
            }
        }
    }

    public function normalizeResponse(mixed $raw): ?array
    {
        $pairs = is_array($raw) ? ($raw['pairs'] ?? $raw) : null;

        if (!is_array($pairs)) {
            return null;
        }

        $clean = [];
        foreach ($pairs as $left => $right) {
            $left = $this->scalar($left);
            $right = $this->scalar($right);

            if ($left !== null && $right !== null) {
                $clean[$left] = $right;
            }
        }

        ksort($clean);

        return $clean === [] ? null : ['pairs' => $clean];
    }

    public function studentPayload(QuestionBank $question, ?string $seed = null): array
    {
        $content = is_array($question->content) ? $question->content : [];

        $left = $this->normalizeEntries($content['left'] ?? []);
        $right = $this->normalizeEntries($content['right'] ?? []);

        // The right column is always shuffled, even without a seed: presenting
        // it in authoring order would show the correct pairing by row position.
        $right = $this->shuffleChoices($right, $seed ?? 'match:' . $question->id, (int) $question->id);

        return $this->baseStudentPayload($question) + [
            'left'  => $left,
            'right' => $right,
        ];
    }

    public function grade(QuestionBank $question, ?array $response, GradingContext $context): GradeResult
    {
        $submitted = $response['pairs'] ?? null;

        if (!is_array($submitted) || $submitted === []) {
            return GradeResult::unanswered();
        }

        $correct = $question->answer_key['pairs'] ?? [];

        if (!is_array($correct) || $correct === []) {
            return GradeResult::pendingReview(['reason' => 'missing_answer_key']);
        }

        $hits = 0;
        foreach ($correct as $left => $right) {
            if (isset($submitted[$left]) && (string) $submitted[$left] === (string) $right) {
                $hits++;
            }
        }

        $breakdown = ['hits' => $hits, 'total' => count($correct), 'submitted' => $submitted];

        if ($hits === count($correct)) {
            return GradeResult::correct($context->marks, $breakdown);
        }

        if ($hits === 0 || !$context->partialCreditEnabled) {
            return GradeResult::incorrect($hits === 0 ? $context->penalty() : 0.0, $breakdown);
        }

        return GradeResult::partial($context->partialMarks($hits / count($correct)), $breakdown);
    }

    public function reviewPayload(QuestionBank $question, ?array $response): array
    {
        $content = is_array($question->content) ? $question->content : [];

        return [
            'question_id'      => $question->id,
            'question_type'    => $this->key(),
            'question'         => $question->question,
            'left'             => $this->normalizeEntries($content['left'] ?? []),
            'right'            => $this->normalizeEntries($content['right'] ?? []),
            'submitted_pairs'  => $response['pairs'] ?? [],
            'correct_pairs'    => $question->answer_key['pairs'] ?? [],
            'solution_html'    => $question->solution_html,
        ];
    }

    /** @return array<int, string> */
    private function idsOf(mixed $entries): array
    {
        return array_column($this->normalizeEntries($entries), 'id');
    }

    /** @return array<int, array{id: string, html: string}> */
    private function normalizeEntries(mixed $entries): array
    {
        if (!is_array($entries)) {
            return [];
        }

        $out = [];
        foreach ($entries as $entry) {
            if (!is_array($entry) || !isset($entry['id'])) {
                continue;
            }

            $out[] = ['id' => (string) $entry['id'], 'html' => (string) ($entry['html'] ?? '')];
        }

        return $out;
    }
}
