<?php

declare(strict_types=1);

namespace App\Services\OnlineExam\Support;

/**
 * Everything a question type needs to know about the paper it is being graded
 * inside — resolved once by ExamGradingService so no type class has to reach
 * back into the exam, the pivot or config to work out what a mark is worth.
 *
 * The resolution order for marks is: per-paper override → the bank's own value.
 * For the negative penalty it is: per-paper override → the bank's own value →
 * a ratio of this question's marks (the JEE convention).
 */
final class GradingContext
{
    public function __construct(
        /** Effective marks for this question in this paper. */
        public readonly float $marks,
        /** Effective penalty for a wrong answer — already a positive number. */
        public readonly float $negativeMarks = 0.0,
        public readonly bool $negativeMarkingEnabled = false,
        public readonly bool $partialCreditEnabled = true,
        public readonly bool $isPractice = false,
    ) {
    }

    /**
     * The penalty to apply for a wrong (but attempted) answer, as a negative
     * number. Unanswered questions never reach here.
     */
    public function penalty(): float
    {
        if (!$this->negativeMarkingEnabled || $this->negativeMarks <= 0) {
            return 0.0;
        }

        return -1 * abs($this->negativeMarks);
    }

    /** Marks for a partially-correct answer, given the fraction earned. */
    public function partialMarks(float $fraction): float
    {
        $fraction = max(0.0, min(1.0, $fraction));

        return round($this->marks * $fraction, 2);
    }
}
