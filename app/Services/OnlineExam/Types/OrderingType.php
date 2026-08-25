<?php

declare(strict_types=1);

namespace App\Services\OnlineExam\Types;

use App\Models\QuestionBank;
use App\Services\OnlineExam\Support\GradeResult;
use App\Services\OnlineExam\Support\GradingContext;
use InvalidArgumentException;

/**
 * Ordering / sequencing — put these in the right order.
 *
 *   content    {"items":[{"id":"i1","html":"…"}]}
 *   answer_key {"order":["i2","i1","i3"]}
 *   response   {"order":["i1","i2","i3"]}
 *
 * Partial credit is scored on ADJACENT PAIRS in the correct relative order,
 * not on absolute positions. Position-matching is badly behaved here: a student
 * who has the whole sequence right but shifted by one scores zero, which does
 * not reflect what they knew. Counting correctly-ordered neighbours gives that
 * student most of the marks and still gives a reversed sequence nearly none.
 */
class OrderingType extends AbstractQuestionType
{
    public function key(): string
    {
        return 'ordering';
    }

    public function label(): string
    {
        return 'Ordering / Sequence';
    }

    public function schema(): array
    {
        return [
            'items' => [
                'type'     => 'repeater',
                'label'    => 'Items (enter them in the CORRECT order)',
                'min'      => 3,
                'rich'     => true,
                'required' => true,
                'help'     => 'Students always see them shuffled.',
            ],
            'importer_columns' => ['sequence'],
        ];
    }

    public function validateDefinition(array $content, array $answerKey): void
    {
        $ids = array_column($this->items($content), 'id');

        if (count($ids) < 3) {
            throw new InvalidArgumentException('An ordering question needs at least three items.');
        }

        if (count($ids) !== count(array_unique($ids))) {
            throw new InvalidArgumentException('Item identifiers must be unique.');
        }

        $order = $answerKey['order'] ?? [];

        if (!is_array($order) || count($order) !== count($ids)) {
            throw new InvalidArgumentException('The correct order must list every item exactly once.');
        }

        if (array_diff($ids, array_map('strval', $order)) !== []) {
            throw new InvalidArgumentException('The correct order does not match the item list.');
        }
    }

    public function normalizeResponse(mixed $raw): ?array
    {
        $order = is_array($raw) ? ($raw['order'] ?? $raw) : null;

        if (!is_array($order)) {
            return null;
        }

        $clean = [];
        foreach ($order as $value) {
            $scalar = $this->scalar($value);
            if ($scalar !== null) {
                $clean[] = $scalar;
            }
        }

        return $clean === [] ? null : ['order' => array_values($clean)];
    }

    public function studentPayload(QuestionBank $question, ?string $seed = null): array
    {
        $items = $this->items(is_array($question->content) ? $question->content : []);

        // Always shuffled — the authoring order IS the answer.
        $items = $this->shuffleChoices($items, $seed ?? 'order:' . $question->id, (int) $question->id);

        return $this->baseStudentPayload($question) + ['items' => $items];
    }

    public function grade(QuestionBank $question, ?array $response, GradingContext $context): GradeResult
    {
        $submitted = $response['order'] ?? null;

        if (!is_array($submitted) || $submitted === []) {
            return GradeResult::unanswered();
        }

        $correct = $question->answer_key['order'] ?? [];

        if (!is_array($correct) || $correct === []) {
            return GradeResult::pendingReview(['reason' => 'missing_answer_key']);
        }

        $correct = array_map('strval', $correct);
        $submitted = array_map('strval', $submitted);

        if ($submitted === $correct) {
            return GradeResult::correct($context->marks, ['exact' => true]);
        }

        // Rank each submitted item by where it belongs, then count how many
        // neighbouring pairs are still in ascending (correct) relative order.
        $rank = array_flip($correct);
        $pairsCorrect = 0;
        $pairsTotal = max(1, count($submitted) - 1);

        for ($i = 0; $i < count($submitted) - 1; $i++) {
            $a = $rank[$submitted[$i]] ?? null;
            $b = $rank[$submitted[$i + 1]] ?? null;

            if ($a !== null && $b !== null && $a < $b) {
                $pairsCorrect++;
            }
        }

        $breakdown = [
            'submitted'      => $submitted,
            'pairs_correct'  => $pairsCorrect,
            'pairs_total'    => $pairsTotal,
        ];

        if ($pairsCorrect === 0 || !$context->partialCreditEnabled) {
            return GradeResult::incorrect($pairsCorrect === 0 ? $context->penalty() : 0.0, $breakdown);
        }

        return GradeResult::partial($context->partialMarks($pairsCorrect / $pairsTotal), $breakdown);
    }

    public function reviewPayload(QuestionBank $question, ?array $response): array
    {
        return [
            'question_id'      => $question->id,
            'question_type'    => $this->key(),
            'question'         => $question->question,
            'items'            => $this->items(is_array($question->content) ? $question->content : []),
            'submitted_order'  => $response['order'] ?? [],
            'correct_order'    => $question->answer_key['order'] ?? [],
            'solution_html'    => $question->solution_html,
        ];
    }

    /** @return array<int, array{id: string, html: string}> */
    private function items(array $content): array
    {
        $items = $content['items'] ?? [];

        if (!is_array($items)) {
            return [];
        }

        $out = [];
        foreach ($items as $item) {
            if (!is_array($item) || !isset($item['id'])) {
                continue;
            }

            $out[] = ['id' => (string) $item['id'], 'html' => (string) ($item['html'] ?? '')];
        }

        return $out;
    }
}
