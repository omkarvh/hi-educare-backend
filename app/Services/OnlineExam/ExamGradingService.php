<?php

declare(strict_types=1);

namespace App\Services\OnlineExam;

use App\Models\OnlineExam;
use App\Models\OnlineExamAnswer;
use App\Models\OnlineExamAttempt;
use App\Models\OnlineExamQuestion;
use App\Models\QuestionBank;
use App\Services\OnlineExam\Support\GradeResult;
use App\Services\OnlineExam\Support\GradingContext;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * The one place an online-exam answer is scored.
 *
 * Before this, grading existed twice — in Parent\OnlineExamController::store()
 * and Api\V1\Parent\OnlineExamController::submitExam() — as near-identical
 * loops using a loose `==` comparison, with the score derivable only at submit
 * time because per-question marks were never stored. That made three things
 * impossible that this class makes routine:
 *
 *   - regrading after a wrong answer key is fixed (marks_awarded is persisted
 *     per answer, so a re-run is just a recompute)
 *   - partial credit and negative marking (needs per-answer marks, not a
 *     running integer)
 *   - a question that a machine cannot grade (short/long answers) coexisting
 *     with ones it can
 */
class ExamGradingService
{
    public function __construct(
        private readonly QuestionTypeRegistry $types,
        private readonly ExamAssemblyService $assembly,
    ) {
    }

    /**
     * Grade one answer in isolation and persist it. Used by autosave in
     * practice mode (instant feedback) and by the full-attempt pass below.
     */
    public function gradeAnswer(
        OnlineExamAnswer $answer,
        QuestionBank $question,
        GradingContext $context
    ): GradeResult {
        $type = $this->types->for($question);
        $result = $type->grade($question, $answer->response, $context);

        $answer->forceFill([
            'is_correct'    => $result->isCorrect,
            'marks_awarded' => $result->marks,
            'review_status' => $result->needsReview
                ? OnlineExamAnswer::REVIEW_PENDING
                : ($type->isAutoGradable() ? OnlineExamAnswer::REVIEW_GRADED : $answer->review_status),
            'meta'          => array_merge($answer->meta ?? [], ['breakdown' => $result->breakdown]),
        ])->save();

        return $result;
    }

    /**
     * Grade every question on the paper for this attempt and write the totals.
     *
     * Deliberately iterates the PAPER, not the submitted answers: a question a
     * student never opened still has to be recorded as unanswered, otherwise
     * "attempted" counts and item analysis silently under-report.
     */
    public function gradeAttempt(OnlineExamAttempt $attempt): OnlineExamAttempt
    {
        $exam = $attempt->exam;

        // The rows THIS attempt was served. On a randomised paper that is a
        // subset — grading the whole paper here would mark every question the
        // student never saw as unanswered and score them near zero.
        $examQuestions = $this->rowsForAttempt($attempt);

        if ($examQuestions->isEmpty()) {
            return $attempt;
        }

        $answers = $attempt->answers()->get()->keyBy('question_bank_id');

        $score = 0.0;
        $maxScore = 0.0;
        $pendingReview = false;

        DB::transaction(function () use (
            $attempt, $exam, $examQuestions, $answers, &$score, &$maxScore, &$pendingReview
        ) {
            foreach ($examQuestions as $row) {
                /** @var QuestionBank|null $question */
                $question = $row->question;

                if (!$question) {
                    // The bank row was deleted out from under the paper. Skip
                    // rather than crash the whole submission.
                    continue;
                }

                $context = $this->contextFor($exam, $row, $question, $attempt);
                $maxScore += $context->marks;

                $answer = $answers->get($question->id);

                if (!$answer) {
                    // Materialize an unanswered row so the paper and the answer
                    // sheet always have the same shape.
                    $answer = $attempt->answers()->create([
                        'school_id'               => $attempt->school_id,
                        'question_bank_id'        => $question->id,
                        'online_exam_question_id' => $row->id,
                        'submitted_answer'        => null,
                        'response'                => null,
                    ]);
                }

                if ($answer->online_exam_question_id === null) {
                    $answer->online_exam_question_id = $row->id;
                }

                $result = $this->gradeAnswer($answer, $question, $context);

                $score += $result->marks;

                if ($result->needsReview) {
                    $pendingReview = true;
                }
            }

            // A negative total is not a meaningful result — negative marking
            // clamps at zero for the paper, not per question.
            $score = max(0.0, round($score, 2));
            $maxScore = round($maxScore, 2);

            $attempt->forceFill([
                'score'      => $score,
                'max_score'  => $attempt->max_score ?? $maxScore,
                'percentage' => $maxScore > 0 ? round($score / $maxScore * 100, 2) : 0,
                'status'     => $pendingReview
                    ? OnlineExamAttempt::STATUS_PENDING_REVIEW
                    : OnlineExamAttempt::STATUS_COMPLETED,
            ])->save();

            // Section scores must exist before the pass/fail call, because a
            // missed section cutoff can fail a paper that passed on total.
            $this->gradeSections($attempt);

            $passed = $this->hasPassed($exam, $score, $maxScore)
                && !$this->failedASectionCutoff($attempt);

            $attempt->forceFill([
                'result_status' => $pendingReview ? 'pending_review' : ($passed ? 'pass' : 'fail'),
            ])->save();
        });

        return $attempt->refresh();
    }

    /**
     * Re-run grading over an already-submitted attempt.
     *
     * This is the answer to "the key was wrong on question 7" — fix the bank
     * row, re-run, and every affected student is re-scored from their stored
     * responses. Their answers are never modified, only the marks derived from
     * them, so it is safe to run repeatedly.
     */
    public function regradeAttempt(OnlineExamAttempt $attempt): OnlineExamAttempt
    {
        return $this->gradeAttempt($attempt);
    }

    /**
     * Regrade every graded attempt on a paper. Returns how many were touched.
     */
    public function regradeExam(OnlineExam $exam): int
    {
        $count = 0;

        $exam->attempts()
            ->graded()
            ->with('exam')
            ->chunkById(100, function (Collection $attempts) use (&$count) {
                foreach ($attempts as $attempt) {
                    $this->regradeAttempt($attempt);
                    $count++;
                }
            });

        return $count;
    }

    /**
     * Recompute an attempt's totals from the marks ALREADY STORED on its
     * answers — without re-grading them.
     *
     * This is the finalize step after a human grades a subjective answer:
     * re-running gradeAttempt() would call the type grader again and reset the
     * examiner's award straight back to "pending", undoing their work. So this
     * reads marks_awarded as given, re-derives the section scores, pass/fail and
     * — once nothing is left pending — flips the attempt out of review.
     */
    public function recomputeTotals(OnlineExamAttempt $attempt): OnlineExamAttempt
    {
        $exam = $attempt->exam;
        $rows = $this->rowsForAttempt($attempt);

        if ($rows->isEmpty()) {
            return $attempt;
        }

        $answers = $attempt->answers()->get()->keyBy('question_bank_id');

        $score = 0.0;
        $maxScore = 0.0;
        $pendingReview = false;

        foreach ($rows as $row) {
            $question = $row->question;

            if (!$question) {
                continue;
            }

            $maxScore += $this->assembly->marksFor($exam, $row, $question);

            $answer = $answers->get($question->id);

            if ($answer) {
                $score += (float) ($answer->marks_awarded ?? 0);

                if ($answer->review_status === OnlineExamAnswer::REVIEW_PENDING) {
                    $pendingReview = true;
                }
            }
        }

        $score = max(0.0, round($score, 2));
        $maxScore = round($maxScore, 2);

        DB::transaction(function () use ($attempt, $exam, $score, $maxScore, $pendingReview) {
            $attempt->forceFill([
                'score'      => $score,
                'max_score'  => $attempt->max_score ?? $maxScore,
                'percentage' => $maxScore > 0 ? round($score / $maxScore * 100, 2) : 0,
                'status'     => $pendingReview
                    ? OnlineExamAttempt::STATUS_PENDING_REVIEW
                    : OnlineExamAttempt::STATUS_COMPLETED,
            ])->save();

            $this->gradeSections($attempt);

            $passed = $this->hasPassed($exam, $score, $maxScore)
                && !$this->failedASectionCutoff($attempt);

            $attempt->forceFill([
                'result_status' => $pendingReview ? 'pending_review' : ($passed ? 'pass' : 'fail'),
            ])->save();
        });

        return $attempt->refresh();
    }

    /**
     * Resolve what this question is worth on this paper.
     *
     * Marks: per-paper override → the bank's value.
     * Penalty: per-paper override → the bank's value → a ratio of the marks.
     */
    public function contextFor(
        OnlineExam $exam,
        OnlineExamQuestion $row,
        QuestionBank $question,
        ?OnlineExamAttempt $attempt = null
    ): GradingContext {
        $settings = $exam->examSettings();

        // Marks resolution (per-paper override → section → difficulty weight →
        // the bank) lives in the assembler, so the builder's live total and the
        // grader can never disagree about what a question is worth.
        $marks = $this->assembly->marksFor($exam, $row, $question);

        $negative = $row->effectiveNegativeMarks($question);

        if ($negative <= 0 && $row->section?->negative_marks !== null) {
            $negative = (float) $row->section->negative_marks;
        }

        if ($negative <= 0) {
            $negative = round($marks * $settings->negativeRatio(), 2);
        }

        return new GradingContext(
            marks: $marks,
            negativeMarks: $negative,
            negativeMarkingEnabled: $settings->negativeMarking(),
            partialCreditEnabled: $settings->partialCredit(),
            isPractice: (bool) ($attempt?->is_practice ?? $exam->isPractice()),
        );
    }

    /**
     * The paper's rows with their bank questions eager-loaded, in order.
     *
     * @return Collection<int, OnlineExamQuestion>
     */
    public function paperRows(OnlineExam $exam): Collection
    {
        // Attachments come along because studentPayload() emits them for every
        // type; loading them here keeps the player off an N+1. `section` is
        // needed for per-section marks and negative-marking overrides.
        return $exam->examQuestions()->with(['question.attachments', 'question.parentQuestion', 'section'])->get();
    }

    /**
     * The rows THIS attempt was actually served — which is not the whole paper
     * when a section picks a random subset.
     *
     * Grading must iterate these, not paperRows(), or a randomised paper would
     * mark every unserved question as unanswered and score everyone near zero.
     *
     * @return Collection<int, OnlineExamQuestion>
     */
    public function rowsForAttempt(OnlineExamAttempt $attempt): Collection
    {
        $exam = $attempt->exam;

        return $this->assembly->assemble($exam, $this->paperRows($exam), $attempt->seed);
    }

    /**
     * Pass/fail. Prefers the percentage threshold when the paper defines one,
     * because a percentage survives the paper's total marks changing; falls
     * back to the legacy absolute `passing_marks`.
     */
    private function hasPassed(OnlineExam $exam, float $score, float $maxScore): bool
    {
        if ($exam->pass_percentage !== null && $maxScore > 0) {
            return ($score / $maxScore * 100) >= (float) $exam->pass_percentage;
        }

        return $score >= (float) ($exam->passing_marks ?? 0);
    }

    /**
     * Score each section of a sectioned paper and record whether its cutoff was
     * met.
     *
     * A section cutoff is a gate, not a contribution: failing one can fail the
     * whole paper even on a high total. That is the point of it in
     * competitive-style papers, and it is why this is evaluated separately from
     * the overall pass mark.
     */
    public function gradeSections(OnlineExamAttempt $attempt): void
    {
        $exam = $attempt->exam;
        $sections = $exam->sections()->get();

        if ($sections->isEmpty() || !$exam->examSettings()->sectionCutoffEnabled()) {
            return;
        }

        $rows = $this->rowsForAttempt($attempt)->groupBy('online_exam_section_id');
        $answers = $attempt->answers()->get()->keyBy('question_bank_id');

        foreach ($sections as $section) {
            $sectionRows = $rows->get($section->id, collect());

            if ($sectionRows->isEmpty()) {
                continue;
            }

            $score = 0.0;
            $max = 0.0;

            foreach ($sectionRows as $row) {
                $max += $this->assembly->marksFor($exam, $row, $row->question, $section);
                $score += (float) ($answers->get($row->question_bank_id)?->marks_awarded ?? 0);
            }

            $score = max(0.0, round($score, 2));
            $max = round($max, 2);

            $cutoffMet = $section->cutoff_percentage === null
                ? null
                : ($max > 0 && ($score / $max * 100) >= (float) $section->cutoff_percentage);

            $attempt->attemptSections()->updateOrCreate(
                ['online_exam_section_id' => $section->id],
                [
                    'school_id'  => $attempt->school_id,
                    'score'      => $score,
                    'max_score'  => $max,
                    'cutoff_met' => $cutoffMet,
                ]
            );
        }
    }

    /** True when any section with a cutoff was missed. */
    public function failedASectionCutoff(OnlineExamAttempt $attempt): bool
    {
        return $attempt->attemptSections()
            ->where('cutoff_met', false)
            ->exists();
    }
}
