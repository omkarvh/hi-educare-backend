<?php

declare(strict_types=1);

namespace App\Services\OnlineExam\Types;

use App\Models\QuestionBank;
use App\Services\OnlineExam\Support\GradeResult;
use App\Services\OnlineExam\Support\GradingContext;
use InvalidArgumentException;

/**
 * Comprehension — a passage with its own sub-questions.
 *
 *   content    {"passage_html":"…"}
 *   answer_key {}   — the container carries no marks
 *   response   never; a container is not answerable
 *
 * This is the one type that is a CONTAINER rather than a question. Its children
 * are ordinary questions (`parent_question_id` pointing here, any type each)
 * and they are what actually get placed on a paper, answered and graded. The
 * container exists so the passage is stored once and the player can render a
 * split pane with the passage pinned beside the questions.
 *
 * Consequences enforced elsewhere:
 *   - QuestionBank::scopeAssignable() excludes it, so it cannot be put on a
 *     paper directly.
 *   - grade() returns unanswered rather than throwing, so a container that ends
 *     up on a paper through a data fix cannot zero a student or crash a submit.
 */
class ComprehensionType extends AbstractQuestionType
{
    public function key(): string
    {
        return 'comprehension';
    }

    public function label(): string
    {
        return 'Comprehension Passage';
    }

    public function isAutoGradable(): bool
    {
        return false;
    }

    public function schema(): array
    {
        return [
            'passage_html' => [
                'type'     => 'rich',
                'label'    => 'Passage',
                'required' => true,
            ],
            'children' => [
                'type'  => 'child_questions',
                'label' => 'Questions about this passage',
                'help'  => 'Each may be any type. These are what go on the paper.',
            ],
            'importer_columns' => [],
        ];
    }

    public function validateDefinition(array $content, array $answerKey): void
    {
        if (trim(strip_tags((string) ($content['passage_html'] ?? ''))) === '') {
            throw new InvalidArgumentException('A comprehension question needs a passage.');
        }
    }

    public function normalizeResponse(mixed $raw): ?array
    {
        return null; // never answered directly
    }

    public function studentPayload(QuestionBank $question, ?string $seed = null): array
    {
        $content = is_array($question->content) ? $question->content : [];

        return $this->baseStudentPayload($question) + [
            'is_container' => true,
            'passage_html' => (string) ($content['passage_html'] ?? ''),
        ];
    }

    public function grade(QuestionBank $question, ?array $response, GradingContext $context): GradeResult
    {
        // Marks come from the children. Reporting "unanswered" keeps a stray
        // container out of the score without penalising anyone.
        return GradeResult::unanswered();
    }

    public function reviewPayload(QuestionBank $question, ?array $response): array
    {
        $content = is_array($question->content) ? $question->content : [];

        return [
            'question_id'   => $question->id,
            'question_type' => $this->key(),
            'question'      => $question->question,
            'passage_html'  => (string) ($content['passage_html'] ?? ''),
        ];
    }
}
