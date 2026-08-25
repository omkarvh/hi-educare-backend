<?php

declare(strict_types=1);

namespace App\Services\OnlineExam\Support;

/**
 * The outcome of grading one answer.
 *
 * `isCorrect` is deliberately nullable and NULL is not "no": it means the
 * question cannot be judged by the machine and is waiting for a human. Keeping
 * that as a third state (rather than false + a flag) is what stops a
 * short-answer question from silently scoring zero on submission.
 */
final class GradeResult
{
    /**
     * @param array<string, mixed> $breakdown per-part detail (e.g. which blanks
     *                                        were right) for the review screen
     */
    private function __construct(
        public readonly float $marks,
        public readonly ?bool $isCorrect,
        public readonly bool $needsReview,
        public readonly array $breakdown = [],
    ) {
    }

    public static function correct(float $marks, array $breakdown = []): self
    {
        return new self($marks, true, false, $breakdown);
    }

    public static function incorrect(float $marks = 0.0, array $breakdown = []): self
    {
        return new self($marks, false, false, $breakdown);
    }

    /** Partial credit — right in part, so neither correct nor simply wrong. */
    public static function partial(float $marks, array $breakdown = []): self
    {
        return new self($marks, false, false, $breakdown + ['partial' => true]);
    }

    /** Unanswered. Never attracts a negative penalty. */
    public static function unanswered(): self
    {
        return new self(0.0, null, false, ['unanswered' => true]);
    }

    /** Awaiting a human grader; carries no marks until they award them. */
    public static function pendingReview(array $breakdown = []): self
    {
        return new self(0.0, null, true, $breakdown);
    }

    public function isUnanswered(): bool
    {
        return ($this->breakdown['unanswered'] ?? false) === true;
    }
}
