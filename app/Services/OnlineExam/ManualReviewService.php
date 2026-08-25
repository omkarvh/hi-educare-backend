<?php

declare(strict_types=1);

namespace App\Services\OnlineExam;

use App\Models\OnlineExam;
use App\Models\OnlineExamAnswer;
use App\Models\OnlineExamAttempt;
use App\Models\OnlineExamQuestion;
use Illuminate\Support\Collection;

/**
 * The subjective-grading queue.
 *
 * A paragraph or a short answer with no accepted-answer list cannot be machine
 * graded, so grading parks it: the answer is `review_status = pending`, its
 * `is_correct` is null, and the whole attempt sits in `pending_review`. Before
 * this service there was nowhere to actually grade those — an exam with one
 * essay question left every student's result stuck "Pending Review" forever.
 *
 * Awarding a mark writes it, then asks ExamGradingService to recompute the
 * attempt from the STORED marks (never a re-grade, which would reset the award).
 * When the last pending answer is graded, the attempt drops out of review with
 * its real pass/fail.
 */
class ManualReviewService
{
    public function __construct(
        private readonly ExamGradingService $grading,
        private readonly QuestionTypeRegistry $types,
    ) {
    }

    /**
     * Attempts on a paper that still need a human, each with how many answers
     * are outstanding — the queue's top level.
     *
     * @return Collection<int, array{attempt: OnlineExamAttempt, pending: int}>
     */
    public function pendingAttempts(OnlineExam $exam): Collection
    {
        return $exam->attempts()
            ->where('status', OnlineExamAttempt::STATUS_PENDING_REVIEW)
            ->with('student')
            ->withCount(['answers as pending_count' => fn ($q) => $q->where('review_status', OnlineExamAnswer::REVIEW_PENDING)])
            ->get()
            ->map(fn (OnlineExamAttempt $a) => ['attempt' => $a, 'pending' => (int) $a->pending_count]);
    }

    /** How many answers across a whole paper are waiting on a human. */
    public function pendingCountForExam(OnlineExam $exam): int
    {
        return OnlineExamAnswer::whereHas('attempt', fn ($q) => $q->where('online_exam_id', $exam->id))
            ->where('review_status', OnlineExamAnswer::REVIEW_PENDING)
            ->count();
    }

    /**
     * The answers on one attempt that need grading, each with the max marks it
     * can be awarded and the marking rubric (never sent to a student, safe here).
     *
     * @return Collection<int, array<string, mixed>>
     */
    public function pendingAnswers(OnlineExamAttempt $attempt): Collection
    {
        $exam = $attempt->exam;

        return $attempt->answers()
            ->pendingReview()
            ->with(['question', 'examQuestion'])
            ->get()
            ->filter(fn (OnlineExamAnswer $a) => $a->question !== null)
            ->map(function (OnlineExamAnswer $answer) use ($exam) {
                $question = $answer->question;
                $max = $this->maxMarksFor($answer);

                return [
                    'answer'   => $answer,
                    'question' => $question,
                    'response' => $this->readableResponse($answer),
                    'max'      => $max,
                    'rubric'   => $question->solution_html,
                ];
            })
            ->values();
    }

    /**
     * Award marks to one pending answer and finalize the attempt if it was the
     * last one outstanding.
     *
     * Marks are clamped to the question's value on this paper — a typo can't
     * hand out 50 on a 5-mark essay. is_correct follows the award: full marks is
     * correct, anything less is not (a partial still shows as "partial" on the
     * result screen because marks_awarded > 0).
     */
    public function award(
        OnlineExamAnswer $answer,
        float $marks,
        ?string $comment = null,
        ?int $reviewerId = null
    ): OnlineExamAttempt {
        $max = $this->maxMarksFor($answer);
        $marks = max(0.0, min($max, round($marks, 2)));

        $answer->forceFill([
            'marks_awarded'    => $marks,
            'is_correct'       => $max > 0 ? $marks >= $max : $marks > 0,
            'review_status'    => OnlineExamAnswer::REVIEW_GRADED,
            'reviewed_by'      => $reviewerId,
            'reviewer_comment' => $comment,
        ])->save();

        return $this->grading->recomputeTotals($answer->attempt);
    }

    /** The marks this answer's question is worth on its paper. */
    private function maxMarksFor(OnlineExamAnswer $answer): float
    {
        $row = $answer->examQuestion;

        if (!$row instanceof OnlineExamQuestion) {
            $row = OnlineExamQuestion::find($answer->online_exam_question_id);
        }

        if (!$row) {
            // No paper row (a legacy answer); fall back to the bank's own marks.
            return (float) ($answer->question->marks ?? 0);
        }

        $exam = $answer->attempt->exam;

        return $this->grading->contextFor($exam, $row, $answer->question)->marks;
    }

    /** A human-readable rendering of the student's typed answer. */
    private function readableResponse(OnlineExamAnswer $answer): string
    {
        $response = $answer->response;

        if (is_string($response)) {
            return $response;
        }

        if (is_array($response)) {
            return (string) ($response['text'] ?? $response['answer'] ?? implode(' ', array_map('strval', $response)));
        }

        return (string) ($answer->submitted_answer ?? '');
    }
}
