<?php

declare(strict_types=1);

namespace App\Services\OnlineExam\Types;

use App\Models\QuestionBank;
use App\Services\OnlineExam\Support\GradeResult;
use App\Services\OnlineExam\Support\GradingContext;
use InvalidArgumentException;

/**
 * True / False.
 *
 *   content    {"true_label":"True","false_label":"False"}   (both optional)
 *   answer_key {"value": true}
 *   response   {"value": true}
 *
 * The labels exist so the same type can render "Yes / No" or a translated pair
 * without becoming a second type.
 */
class TrueFalseType extends AbstractQuestionType
{
    public function key(): string
    {
        return 'true_false';
    }

    public function label(): string
    {
        return 'True or False';
    }

    public function schema(): array
    {
        return [
            'answer' => [
                'type'     => 'boolean_choice',
                'label'    => 'Correct answer',
                'required' => true,
            ],
            'true_label' => [
                'type'    => 'string',
                'label'   => 'Label for “true”',
                'default' => 'True',
            ],
            'false_label' => [
                'type'    => 'string',
                'label'   => 'Label for “false”',
                'default' => 'False',
            ],
            'importer_columns' => ['answer'],
        ];
    }

    public function validateDefinition(array $content, array $answerKey): void
    {
        if (!array_key_exists('value', $answerKey)) {
            throw new InvalidArgumentException('Choose whether the statement is true or false.');
        }

        if (!is_bool($answerKey['value'])) {
            throw new InvalidArgumentException('The true/false answer must be stored as a boolean.');
        }
    }

    public function normalizeResponse(mixed $raw): ?array
    {
        $value = is_array($raw) ? ($raw['value'] ?? null) : $raw;

        if ($value === null || $value === '') {
            return null;
        }

        if (is_bool($value)) {
            return ['value' => $value];
        }

        // Accepts "true"/"false", "1"/"0", "yes"/"no", and the legacy "A"/"B"
        // that pre-upgrade true/false questions were authored as MCQs with.
        $normalized = strtolower(trim((string) $value));

        return match ($normalized) {
            'true', '1', 'yes', 'y', 't', 'a' => ['value' => true],
            'false', '0', 'no', 'n', 'f', 'b' => ['value' => false],
            default => null,
        };
    }

    public function studentPayload(QuestionBank $question, ?string $seed = null): array
    {
        $content = is_array($question->content) ? $question->content : [];

        // Never shuffled — a True/False pair whose order moves between refreshes
        // is disorienting for no benefit.
        return $this->baseStudentPayload($question) + [
            'choices' => [
                ['id' => 'true',  'html' => (string) ($content['true_label'] ?? 'True')],
                ['id' => 'false', 'html' => (string) ($content['false_label'] ?? 'False')],
            ],
            'options' => [
                'true'  => (string) ($content['true_label'] ?? 'True'),
                'false' => (string) ($content['false_label'] ?? 'False'),
            ],
        ];
    }

    public function grade(QuestionBank $question, ?array $response, GradingContext $context): GradeResult
    {
        if ($response === null || !array_key_exists('value', $response)) {
            return GradeResult::unanswered();
        }

        $correct = $question->answer_key['value'] ?? null;

        if (!is_bool($correct)) {
            return GradeResult::pendingReview(['reason' => 'missing_answer_key']);
        }

        if ($response['value'] === $correct) {
            return GradeResult::correct($context->marks, ['value' => $response['value']]);
        }

        return GradeResult::incorrect($context->penalty(), ['value' => $response['value']]);
    }

    public function reviewPayload(QuestionBank $question, ?array $response): array
    {
        return [
            'question_id'      => $question->id,
            'question_type'    => $this->key(),
            'question'         => $question->question,
            'submitted_value'  => $response['value'] ?? null,
            'correct_value'    => $question->answer_key['value'] ?? null,
            'solution_html'    => $question->solution_html,
        ];
    }
}
