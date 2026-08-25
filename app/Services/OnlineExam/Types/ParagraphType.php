<?php

declare(strict_types=1);

namespace App\Services\OnlineExam\Types;

use App\Models\QuestionBank;
use App\Services\OnlineExam\Support\GradeResult;
use App\Services\OnlineExam\Support\GradingContext;
use InvalidArgumentException;

/**
 * Long / essay answer. Always graded by a human.
 *
 *   content    {"min_words":50,"max_words":500,"rubric_html":"…"}
 *   answer_key {}   — there is nothing to key
 *   response   {"text":"…"}
 *
 * The rubric is stored on the question so the grader sees the marking scheme
 * next to the answer rather than hunting for the paper it came from.
 */
class ParagraphType extends AbstractQuestionType
{
    public function key(): string
    {
        return 'paragraph';
    }

    public function label(): string
    {
        return 'Paragraph / Essay';
    }

    public function isAutoGradable(): bool
    {
        return false;
    }

    public function schema(): array
    {
        return [
            'min_words'   => ['type' => 'number', 'label' => 'Minimum words', 'default' => 0],
            'max_words'   => ['type' => 'number', 'label' => 'Maximum words', 'default' => 500],
            'rubric_html' => [
                'type'  => 'rich',
                'label' => 'Marking rubric (shown to the grader, never to the student)',
            ],
            'importer_columns' => [],
        ];
    }

    public function validateDefinition(array $content, array $answerKey): void
    {
        $min = (int) ($content['min_words'] ?? 0);
        $max = (int) ($content['max_words'] ?? 0);

        if ($min < 0 || $max < 0) {
            throw new InvalidArgumentException('Word limits cannot be negative.');
        }

        if ($max > 0 && $min > $max) {
            throw new InvalidArgumentException('The minimum word count cannot exceed the maximum.');
        }
    }

    public function normalizeResponse(mixed $raw): ?array
    {
        $text = is_array($raw) ? ($raw['text'] ?? null) : $raw;

        if (!is_string($text) || trim($text) === '') {
            return null;
        }

        return ['text' => $text];
    }

    public function studentPayload(QuestionBank $question, ?string $seed = null): array
    {
        $content = is_array($question->content) ? $question->content : [];

        // rubric_html is pointedly NOT included — it is the marking scheme.
        return $this->baseStudentPayload($question) + [
            'input'     => 'textarea',
            'min_words' => (int) ($content['min_words'] ?? 0),
            'max_words' => (int) ($content['max_words'] ?? 500),
        ];
    }

    public function grade(QuestionBank $question, ?array $response, GradingContext $context): GradeResult
    {
        $text = $response['text'] ?? null;

        if ($text === null || trim((string) $text) === '') {
            return GradeResult::unanswered();
        }

        return GradeResult::pendingReview([
            'reason'     => 'needs_human',
            'word_count' => str_word_count(strip_tags((string) $text)),
        ]);
    }

    public function reviewPayload(QuestionBank $question, ?array $response): array
    {
        $content = is_array($question->content) ? $question->content : [];

        return [
            'question_id'    => $question->id,
            'question_type'  => $this->key(),
            'question'       => $question->question,
            'submitted_text' => $response['text'] ?? null,
            'rubric_html'    => $content['rubric_html'] ?? null,
            'solution_html'  => $question->solution_html,
        ];
    }
}
