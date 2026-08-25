<?php

declare(strict_types=1);

namespace App\Services\OnlineExam;

use App\Models\OnlineExam;
use App\Models\OnlineExamAnswer;
use App\Models\OnlineExamAttempt;
use App\Models\OnlineExamSchedule;
use App\Models\Student;
use App\Services\OnlineExam\Support\AttemptNotAllowed;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * The lifecycle of one student's sitting: may they start, what do they see,
 * what happens when they answer, and what happens when they submit.
 *
 * This exists because that logic was previously written three times — in
 * Parent\OnlineExamController::show(), Api\V1\Parent\OnlineExamController::
 * startOrShowExam() and ::submitExam() — and the three copies had drifted:
 * one checked the section but not the class, one skipped the exam window
 * entirely on submit, and only one of them enforced the timer. Any rule added
 * to one copy was a rule missing from the other two.
 */
class AttemptService
{
    public function __construct(
        private readonly QuestionTypeRegistry $types,
        private readonly ExamGradingService $grading,
        private readonly ExamAssemblyService $assembly,
        private readonly AdaptivePracticeService $practice,
    ) {
    }

    // ------------------------------------------------------------ eligibility

    /**
     * May this student open this paper at all? Throws with a specific reason,
     * so callers never have to reconstruct why.
     *
     * @throws AttemptNotAllowed
     */
    public function assertCanAttempt(OnlineExam $exam, Student $student): void
    {
        $this->resolveSchedule($exam, $student);
    }

    /**
     * Which schedule this student may sit right now.
     *
     * A paper can be scheduled many times for many class/section targets, so
     * "can this student attempt it" and "under which window" are the same
     * question. Returns null for a legacy paper with no schedule rows, in which
     * case the exam's own class/section/time columns were already checked.
     *
     * @throws AttemptNotAllowed
     */
    public function resolveSchedule(OnlineExam $exam, Student $student): ?OnlineExamSchedule
    {
        $enrolment = $student->currentSession;

        if (!$enrolment) {
            throw AttemptNotAllowed::noSession();
        }

        if (!$exam->isPublished()) {
            throw AttemptNotAllowed::notPublished();
        }

        $classId = (int) $enrolment->school_class_id;
        $sectionId = (int) $enrolment->section_id;

        $schedules = $exam->schedules()->with('targets')->get();

        if ($schedules->isEmpty()) {
            // Legacy paper the backfill never reached. Fall back to the exam's
            // own columns rather than locking the student out.
            $this->assertLegacyWindow($exam, $classId, $sectionId);

            return null;
        }

        $targeted = $schedules->filter(
            fn (OnlineExamSchedule $s) => $s->is_active && $s->covers($classId, $sectionId)
        );

        if ($targeted->isEmpty()) {
            throw AttemptNotAllowed::wrongClass();
        }

        // Practice sets ignore the window entirely — a deadline would defeat
        // the point of practising.
        if ($exam->isPractice()) {
            return $targeted->first();
        }

        $now = Carbon::now();

        $open = $targeted->first(fn (OnlineExamSchedule $s) => $s->isOpen($now));

        if ($open) {
            return $open;
        }

        // Nothing open: say which way it missed, because "not started" and
        // "already ended" need very different responses from a student.
        $upcoming = $targeted->contains(fn (OnlineExamSchedule $s) => $now->isBefore($s->starts_at));

        throw $upcoming ? AttemptNotAllowed::notStarted() : AttemptNotAllowed::ended();
    }

    /**
     * The pre-schedule eligibility rules, kept for papers with no schedule row.
     *
     * @throws AttemptNotAllowed
     */
    private function assertLegacyWindow(OnlineExam $exam, int $classId, int $sectionId): void
    {
        // Both dimensions. The old web copy tested only the section, which let
        // a student in another class with a colliding section id through.
        if ((int) $exam->school_class_id !== $classId || (int) $exam->section_id !== $sectionId) {
            throw AttemptNotAllowed::wrongClass();
        }

        if ($exam->isPractice()) {
            return;
        }

        $now = Carbon::now();

        if ($exam->start_time && $now->isBefore($exam->start_time)) {
            throw AttemptNotAllowed::notStarted();
        }

        if ($exam->end_time && $now->isAfter($exam->end_time)) {
            throw AttemptNotAllowed::ended();
        }
    }

    /**
     * How many attempts this paper allows; null means unlimited.
     *
     * A schedule may raise or lower the paper's own limit — the same paper run
     * as a graded test for one class and as open revision for another.
     */
    public function maxAttempts(OnlineExam $exam, ?OnlineExamSchedule $schedule = null): ?int
    {
        if ($schedule?->max_attempts !== null) {
            return max(1, (int) $schedule->max_attempts);
        }

        $settings = $exam->examSettings();

        if ($exam->isPractice()) {
            // Practice defaults to unlimited unless a cap is set explicitly.
            return $settings->get('max_attempts') !== null
                ? max(1, (int) $settings->get('max_attempts'))
                : null;
        }

        return $settings->maxAttempts();
    }

    /**
     * Can the student do something with this paper right now — start it, carry
     * on with it, or sit it again?
     *
     * This is the rule behind every "N to take" count. It lives here because it
     * was implemented twice (once in the web controller, once in the Flutter
     * model) and the two drifted: an in-progress sitting counted on the app and
     * not on the web, so the same student saw "1 to take" and "0 to take" on
     * two screens. One definition, both surfaces.
     *
     * An unfinished sitting counts — the paper still needs doing, and the
     * resume banner is a shortcut to it, not a replacement for it.
     */
    public function isActionable(
        OnlineExam $exam,
        ?OnlineExamAttempt $latest,
        int $attemptsUsed = 0,
        ?int $maxAttempts = null
    ): bool {
        // Practice ignores the window; everything else has to be open now.
        // "Upcoming" is deliberately not actionable — it cannot be sat yet.
        if (!$exam->isPractice() && $exam->windowState() !== 'active') {
            return false;
        }

        if ($latest === null) {
            return true;
        }

        if (!$latest->isFinished()) {
            return true;
        }

        $maxAttempts ??= $this->maxAttempts($exam);

        return $maxAttempts === null || $attemptsUsed < $maxAttempts;
    }

    // ------------------------------------------------------------------ start

    /**
     * Resume the student's open attempt, or begin a new one.
     *
     * Returns the attempt. Callers that need to know a completed attempt was
     * found should check ->isFinished() on the result: for a single-attempt
     * paper the finished attempt is returned as-is (the caller redirects to the
     * result), and for a multi-attempt paper a fresh attempt is started.
     *
     * @throws AttemptNotAllowed
     */
    public function startOrResume(OnlineExam $exam, Student $student, string $via = 'web'): OnlineExamAttempt
    {
        $schedule = $this->resolveSchedule($exam, $student);

        $open = $exam->attempts()
            ->where('student_id', $student->id)
            ->whereIn('status', [OnlineExamAttempt::STATUS_IN_PROGRESS, OnlineExamAttempt::STATUS_PAUSED])
            ->orderByDesc('attempt_number')
            ->first();

        if ($open) {
            $open->forceFill(['last_activity_at' => now()])->save();

            return $open;
        }

        $used = (int) $exam->attempts()->where('student_id', $student->id)->count();
        $max = $this->maxAttempts($exam, $schedule);

        if ($used > 0) {
            if ($max !== null && $used >= $max) {
                // Single-attempt papers land here on a revisit. Hand back the
                // finished attempt so the caller can show the result rather
                // than an error — that is what both old controllers did.
                $latest = $exam->attempts()
                    ->where('student_id', $student->id)
                    ->orderByDesc('attempt_number')
                    ->first();

                if ($latest) {
                    return $latest;
                }

                throw AttemptNotAllowed::attemptsExhausted($max);
            }
        }

        return $this->createAttempt($exam, $student, $used + 1, $via, $schedule);
    }

    private function createAttempt(
        OnlineExam $exam,
        Student $student,
        int $number,
        string $via,
        ?OnlineExamSchedule $schedule
    ): OnlineExamAttempt {
        // The seed has to exist BEFORE max_score is computed, because on a
        // randomised paper the seed decides which questions this attempt gets
        // and therefore what it is out of.
        $seed = Str::random(32);

        $rows = $this->assembly->assemble($exam, $this->grading->paperRows($exam), $seed);
        $maxScore = $this->assembly->totalMarks($exam, $rows);

        return DB::transaction(function () use ($exam, $student, $number, $via, $maxScore, $seed, $schedule) {
            return $exam->attempts()->create([
                'school_id'              => $student->school_id,
                'online_exam_schedule_id' => $schedule?->id,
                'student_id'             => $student->id,
                'attempt_number'         => $number,
                // Per-attempt seed. Stored so a refresh reproduces both the same
                // question SELECTION and the same order — a paper that reshuffles
                // under the student invalidates the palette they were using.
                'seed'               => $seed,
                'attempt_started_at' => now(),
                'last_activity_at'   => now(),
                'status'             => OnlineExamAttempt::STATUS_IN_PROGRESS,
                'is_practice'        => $exam->isPractice(),
                'submitted_via'      => $via,
                'max_score'          => round((float) $maxScore, 2),
                'meta'               => ['schema_version' => 2],
            ]);
        });
    }

    // --------------------------------------------------------------- delivery

    /**
     * The paper as the student should see it — built exclusively through each
     * type's studentPayload(), which is the only serializer permitted to touch
     * a question during a live attempt. Nothing here can emit an answer key.
     *
     * @return Collection<int, array<string, mixed>>
     */
    public function questionsFor(OnlineExamAttempt $attempt): Collection
    {
        $exam = $attempt->exam;
        $settings = $exam->examSettings();
        $seed = $attempt->seed;

        // Selection AND ordering both come from the assembler, so what the
        // player renders and what the grader scores can never diverge.
        $rows = $this->grading->rowsForAttempt($attempt);

        $sections = $exam->sections()->get()->keyBy('id');

        $payloads = $rows
            ->filter(fn ($row) => $row->question !== null)
            ->map(function ($row) use ($seed, $settings, $exam, $sections) {
                $question = $row->question;
                $type = $this->types->for($question);
                $section = $sections->get($row->online_exam_section_id);

                $payload = $type->studentPayload($question, $settings->shuffleOptions() ? $seed : null) + [
                    'exam_question_id' => $row->id,
                    'position'         => $row->position,
                    'section_id'       => $row->online_exam_section_id,
                    'section_name'     => $section?->name,
                    // What the question is worth ON THIS PAPER — the override,
                    // the section rate, or the difficulty weight.
                    'marks'            => $this->assembly->marksFor($exam, $row, $question, $section),
                ];

                // Difficulty is hidden during a real exam (knowing a question
                // is Hard changes whether a student attempts it) but useful in
                // practice mode.
                if ($settings->showDifficultyToStudent() || $exam->isPractice()) {
                    $payload['difficulty'] = $question->difficulty;
                }

                // A comprehension child carries its passage so the player can
                // pin it beside the question — without it the sub-question is
                // unanswerable, since the container itself is never on the paper.
                $parent = $question->parentQuestion;
                if ($parent && $parent->question_type === 'comprehension') {
                    $passage = is_array($parent->content) ? ($parent->content['passage_html'] ?? '') : '';
                    if ($passage !== '') {
                        $payload['passage_html'] = (string) $passage;
                    }
                }

                return $payload;
            })
            ->values();

        return $payloads;
    }

    /** Seconds left, from the server's clock — never the client's. */
    public function remainingSeconds(OnlineExamAttempt $attempt): int
    {
        $exam = $attempt->exam;

        if ($exam->isPractice()) {
            return 0; // untimed
        }

        if ($attempt->status === OnlineExamAttempt::STATUS_PAUSED && $attempt->remaining_seconds !== null) {
            return max(0, (int) $attempt->remaining_seconds);
        }

        // A schedule may override the paper's duration — the same paper run as
        // a 30-minute test for one class and a 45-minute one for another.
        $duration = $attempt->schedule?->duration_minutes ?? (int) $exam->duration_minutes;

        $deadline = $attempt->attempt_started_at->copy()->addMinutes((int) $duration);

        // The window's close time also caps the attempt: starting two minutes
        // before it shuts gives two minutes, not the full duration.
        $windowEnd = $attempt->schedule?->ends_at ?? $exam->end_time;

        if ($windowEnd && $windowEnd->isBefore($deadline)) {
            $deadline = $windowEnd->copy();
        }

        return max(0, (int) now()->diffInSeconds($deadline, false));
    }

    /**
     * The sections of this paper as the player needs them: order, name,
     * instructions and each one's own countdown.
     *
     * @return Collection<int, array<string, mixed>>
     */
    public function sectionsFor(OnlineExamAttempt $attempt): Collection
    {
        $exam = $attempt->exam;
        $sections = $exam->sections()->get();

        // A single implicit section is not worth rendering tabs for.
        if ($sections->count() <= 1) {
            return collect();
        }

        $progress = $attempt->attemptSections()->get()->keyBy('online_exam_section_id');

        return $sections->map(function ($section) use ($progress, $exam) {
            $row = $progress->get($section->id);

            return [
                'id'                => $section->id,
                'name'              => $section->name,
                'instructions_html' => $section->instructions_html,
                'duration_minutes'  => $section->duration_minutes,
                'is_optional'       => $section->is_optional,
                'is_locked'         => (bool) ($row?->is_locked ?? false),
                'navigation_locked' => $exam->examSettings()->sectionNavigationLocked(),
            ];
        })->values();
    }

    // ---------------------------------------------------------------- answers

    /**
     * Persist one answer mid-attempt. This is what makes a dropped connection
     * survivable, and until now it existed only on the API — the web player had
     * no autosave at all, so a refresh lost everything.
     *
     * @throws AttemptNotAllowed
     */
    public function saveAnswer(
        OnlineExamAttempt $attempt,
        int $questionBankId,
        mixed $rawResponse,
        bool $markedForReview = false
    ): OnlineExamAnswer {
        if ($attempt->isFinished()) {
            throw AttemptNotAllowed::alreadySubmitted();
        }

        $exam = $attempt->exam;

        if (!$exam->isPractice() && $exam->end_time && now()->isAfter($exam->end_time)) {
            throw AttemptNotAllowed::ended();
        }

        // Look up among the rows THIS attempt was served, not the whole paper:
        // on a randomised paper the two differ, and accepting an answer to a
        // question the student was never given would store a row the grader
        // then ignores — confusing to debug and pointless to keep.
        $row = $this->grading->rowsForAttempt($attempt)
            ->firstWhere('question_bank_id', $questionBankId);

        if (!$row || !$row->question) {
            throw new AttemptNotAllowed('That question is not part of this exam.', 422, 'unknown_question');
        }

        $type = $this->types->for($row->question);
        $response = $type->normalizeResponse($rawResponse);

        $answer = $attempt->answers()->updateOrCreate(
            ['question_bank_id' => $questionBankId],
            [
                'school_id'               => $attempt->school_id,
                'online_exam_question_id' => $row->id,
                'response'                => $response,
                // Dual-write the legacy column for single-choice types so the
                // existing result views keep rendering during the transition.
                'submitted_answer'        => $this->legacyScalar($response),
                'is_marked_for_review'    => $markedForReview,
                'visited_at'              => now(),
            ]
        );

        $attempt->forceFill(['last_activity_at' => now()])->save();

        // Practice mode grades as you go — that instant feedback is the whole
        // point of a practice set. Real exams grade only on submit.
        if ($exam->isPractice()) {
            $result = $this->grading->gradeAnswer(
                $answer,
                $row->question,
                $this->grading->contextFor($exam, $row, $row->question, $attempt)
            );

            // Fold the outcome into the student's practice history and the topic
            // ladder — but not while it's parked for manual review (a subjective
            // answer isn't evidence of mastery until a human has graded it).
            if (!$result->needsReview && $attempt->student) {
                $this->practice->record($attempt->student, $row->question, (bool) $result->isCorrect);
            }
        }

        return $answer->refresh();
    }

    /**
     * The instant-feedback payload for a just-saved PRACTICE answer — whether it
     * was right, the marks, and the per-type review (correct answer + solution).
     *
     * Only ever built for practice: showing the answer key mid-attempt would
     * wreck a real exam. The solution is still withheld when the paper hides it.
     *
     * @return array<string, mixed>
     */
    public function practiceFeedback(OnlineExamAttempt $attempt, OnlineExamAnswer $answer): array
    {
        $question = $answer->question ?? \App\Models\QuestionBank::find($answer->question_bank_id);
        $review = $this->types->for($question)->reviewPayload($question, $answer->response);

        if ($attempt->exam->examSettings()->hideSolutions()) {
            unset($review['solution_html'], $review['rubric_html']);
        }

        return [
            'is_correct'    => $answer->is_correct,
            'marks_awarded' => (float) $answer->marks_awarded,
            'needs_review'  => $answer->review_status === OnlineExamAnswer::REVIEW_PENDING,
            'review'        => $review,
        ];
    }

    /**
     * The legacy varchar equivalent of a structured response, where one exists.
     * Multi-value types have no scalar form and store null there.
     */
    private function legacyScalar(?array $response): ?string
    {
        if ($response === null) {
            return null;
        }

        if (isset($response['choice'])) {
            return (string) $response['choice'];
        }

        if (isset($response['value']) && is_bool($response['value'])) {
            return $response['value'] ? 'true' : 'false';
        }

        return null;
    }

    // ----------------------------------------------------------------- submit

    /**
     * Close the attempt and grade it.
     *
     * `$answers` is the whole answer map from a final submit (the player posts
     * everything it has, so a student whose autosave failed still submits
     * successfully); pass null when the attempt was already saved answer by
     * answer.
     *
     * @param array<int|string, mixed>|null $answers
     * @throws AttemptNotAllowed
     */
    public function submit(
        OnlineExamAttempt $attempt,
        ?array $answers = null,
        string $via = 'web',
        string $reason = 'manual'
    ): OnlineExamAttempt {
        if ($attempt->isFinished()) {
            throw AttemptNotAllowed::alreadySubmitted();
        }

        $exam = $attempt->exam;

        // The timer is authoritative on the server. A grace window absorbs the
        // round trip of a submit fired exactly as the clock hits zero — the
        // legacy controller allowed 15s and that is preserved.
        if (!$exam->isPractice() && $reason === 'manual') {
            $grace = (int) config('online_exam.attempts.submit_grace_seconds', 15);
            $deadline = $attempt->attempt_started_at
                ->copy()
                ->addMinutes((int) $exam->duration_minutes)
                ->addSeconds($grace);

            if (now()->isAfter($deadline)) {
                throw AttemptNotAllowed::timeOver();
            }
        }

        if (is_array($answers)) {
            foreach ($answers as $questionId => $raw) {
                try {
                    $this->saveAnswer($attempt, (int) $questionId, $raw);
                } catch (AttemptNotAllowed $e) {
                    // One unknown question id in the payload must not sink the
                    // whole submission — the rest of the paper still counts.
                    if ($e->reason !== 'unknown_question') {
                        throw $e;
                    }
                }
            }
        }

        $attempt->forceFill([
            'attempt_ended_at' => now(),
            'submitted_via'    => $via,
            'auto_submitted'   => $reason !== 'manual',
            'submit_reason'    => $reason,
            'status'           => OnlineExamAttempt::STATUS_COMPLETED,
        ])->save();

        return $this->grading->gradeAttempt($attempt);
    }

    /**
     * Submit an attempt whose timer has run out. Bypasses the manual-submit
     * grace check by design — this is the server closing the attempt, not the
     * student, so "too late" is not a reason to refuse.
     */
    public function autoSubmit(OnlineExamAttempt $attempt, string $reason = 'timeout'): OnlineExamAttempt
    {
        return $this->submit($attempt, null, $attempt->submitted_via ?? 'web', $reason);
    }

    /**
     * What a student-facing submit should actually do: submit, or — when the
     * clock ran out first — close the attempt as a timeout.
     *
     * Refusing a late submit outright left the attempt in progress forever and
     * showed the student a failure dialog for something they could not fix
     * (a client that backgrounded, a resumed sitting whose duration had
     * elapsed). The answers were autosaved as they went, so closing it loses
     * nothing: the late payload is deliberately dropped, and only what was
     * stored before the deadline is graded.
     *
     * Check `$attempt->submit_reason === 'timeout'` to tell the caller which
     * path ran. The decision is the server's alone — a client is never allowed
     * to declare its own submit a timeout and skip the grace check.
     *
     * @param array<int|string, mixed>|null $answers
     * @throws AttemptNotAllowed
     */
    public function submitOrTimeout(
        OnlineExamAttempt $attempt,
        ?array $answers,
        string $via = 'web'
    ): OnlineExamAttempt {
        try {
            return $this->submit($attempt, $answers, $via);
        } catch (AttemptNotAllowed $e) {
            if ($e->reason !== 'time_over') {
                throw $e;
            }

            return $this->autoSubmit($attempt);
        }
    }
}
