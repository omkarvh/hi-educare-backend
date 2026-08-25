<?php

declare(strict_types=1);

namespace App\Services\OnlineExam;

use App\Models\AcademicSession;
use App\Models\OnlineExam;
use App\Models\OnlineExamAttempt;
use App\Models\QuestionBank;
use App\Models\Student;
use App\Models\Subject;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * "Practise my weak topics" — the caller the ladder never had.
 *
 * AdaptivePracticeService could already pick the right next question; nothing
 * asked it to outside a teacher's practice paper. This turns the weakest topics
 * from the mastery report into a set the student can actually sit.
 *
 * HOW THE SET IS STORED — the decision the plan flagged. An ad-hoc set is a
 * real (hidden) OnlineExam owned by one student, not an attempt with a null
 * exam id:
 *
 *   - every FK stays intact, so the player, autosave, grader, result presenter,
 *     answer review and mastery report all work on it with no branching and no
 *     "if this attempt has no paper" special case in a dozen call sites;
 *   - `practice_for_student_id` keeps it out of the catalogue (see
 *     OnlineExam::scopeCatalogue) and ties its lifetime to the student.
 *
 * The cost is rows: one paper plus N pivot rows per generated set. That is the
 * trade — a few cheap rows against branching every read path in the module.
 *
 * The pool ALWAYS comes from PracticePoolService, never from the bank directly.
 * That is what stops a student being handed a question from a paper they have
 * not sat yet (see that class for the rule).
 */
class WeakTopicPracticeService
{
    /** Questions in a generated set — long enough to move a ladder, short enough to finish. */
    public const DEFAULT_SIZE = 10;

    /** How many weak topics a set draws from by default. */
    public const DEFAULT_TOPIC_SPAN = 3;

    public function __construct(
        private readonly PracticePoolService $pool,
        private readonly AdaptivePracticeService $practice,
    ) {
    }

    /**
     * The student's weakest topics, optionally within one subject — what the
     * "practise these" prompt offers.
     *
     * @return Collection<int, array<string, mixed>>
     */
    public function weakTopicsFor(Student $student, ?int $subjectId = null, int $limit = self::DEFAULT_TOPIC_SPAN): Collection
    {
        // topicMastery() is already sorted weakest-first.
        $topics = $this->practice->topicMastery($student);

        if ($subjectId !== null) {
            $subjectTopicIds = DB::table('question_topics')
                ->where('subject_id', $subjectId)
                ->whereNull('deleted_at')
                ->pluck('id')
                ->map(fn ($id) => (int) $id)
                ->all();

            $topics = $topics->filter(
                fn (array $row) => in_array($row['topic_id'], $subjectTopicIds, true)
            );
        }

        return $topics->take($limit)->values();
    }

    /**
     * An unfinished ad-hoc set, if the student walked away from one.
     *
     * Offered before generating a new one — otherwise a student who closes the
     * tab accumulates a half-answered set every time they tap the button.
     */
    public function unfinishedSetFor(Student $student): ?OnlineExam
    {
        $attempt = OnlineExamAttempt::query()
            ->where('student_id', $student->id)
            ->whereIn('status', [
                OnlineExamAttempt::STATUS_IN_PROGRESS,
                OnlineExamAttempt::STATUS_PAUSED,
            ])
            ->whereHas('exam', fn ($q) => $q->adHocFor((int) $student->id))
            ->latest('attempt_started_at')
            ->first();

        return $attempt?->exam;
    }

    /**
     * Build a playable set from the student's weak topics.
     *
     * Returns null when there is genuinely nothing to serve — no enrolment, or
     * every candidate question is withheld. The caller must say so rather than
     * opening an empty paper.
     *
     * @param  array<int, int>|null $topicIds  explicit topics; null = the weakest ones
     */
    public function generate(
        Student $student,
        int $subjectId,
        ?array $topicIds = null,
        int $size = self::DEFAULT_SIZE
    ): ?OnlineExam {
        $enrolment = $student->currentSession;

        if (!$enrolment) {
            return null;
        }

        if ($topicIds === null) {
            $topicIds = $this->weakTopicsFor($student, $subjectId)
                ->pluck('topic_id')
                ->map(fn ($id) => (int) $id)
                ->all();
        }

        // No history yet means no weak topics yet — fall back to the whole
        // subject rather than refusing. A first-time practiser has to start
        // somewhere, and the ladder starts everyone at the middle rung.
        $pool = $this->pool->poolFor($student, $subjectId, $topicIds ?: null);

        if ($pool->isEmpty() && $topicIds) {
            $pool = $this->pool->poolFor($student, $subjectId);
        }

        if ($pool->isEmpty()) {
            return null;
        }

        $picked = $this->pick($student, $pool, $size);

        if ($picked->isEmpty()) {
            return null;
        }

        return $this->storeSet($student, $subjectId, $picked, $topicIds);
    }

    // ── internals ─────────────────────────────────────────────────────────────

    /**
     * Draw questions one at a time through the ladder, removing each pick so the
     * same question cannot appear twice in one set.
     *
     * The ladder can run dry before the set is full — it returns nothing once
     * every remaining candidate is off-band or freshly mastered. Rather than
     * hand back a two-question set, top up from what is left: a slightly
     * off-band question is a far better outcome than a dead end, and the
     * questions are all still pool-approved, so nothing leaks.
     *
     * @param  Collection<int, QuestionBank> $pool
     * @return Collection<int, QuestionBank>
     */
    private function pick(Student $student, Collection $pool, int $size): Collection
    {
        $picked = new Collection();
        $remaining = $pool->keyBy('id');

        while ($picked->count() < $size && $remaining->isNotEmpty()) {
            $next = $this->practice->nextQuestion($student, $remaining->values());

            if ($next === null) {
                break;
            }

            $picked->push($next);
            $remaining->forget($next->id);
        }

        if ($picked->count() < $size && $remaining->isNotEmpty()) {
            $picked = $picked->concat(
                $remaining->values()->shuffle()->take($size - $picked->count())
            );
        }

        return $picked->values();
    }

    /**
     * Persist the set as a hidden per-student practice paper.
     *
     * Every legacy NOT-NULL column on `online_exams` must be set here —
     * duration_minutes, start_time, end_time, total_marks and passing_marks
     * have no DB default, and omitting one is how quickStore once 500'd.
     *
     * @param Collection<int, QuestionBank> $questions
     * @param array<int, int>               $topicIds
     */
    private function storeSet(Student $student, int $subjectId, Collection $questions, array $topicIds): OnlineExam
    {
        $enrolment = $student->currentSession;
        $now = Carbon::now();
        $subjectName = Subject::withoutGlobalScopes()->whereKey($subjectId)->value('name') ?? 'Practice';

        return DB::transaction(function () use ($student, $enrolment, $subjectId, $subjectName, $questions, $topicIds, $now) {
            $exam = OnlineExam::create([
                'school_id'               => $student->school_id,
                'academic_session_id'     => AcademicSession::where('school_id', $student->school_id)
                    ->where('is_current', true)
                    ->value('id'),
                'school_class_id'         => $enrolment->school_class_id,
                'section_id'              => $enrolment->section_id,
                'subject_id'              => $subjectId,
                'title'                   => 'Practice · ' . $subjectName,
                'type'                    => OnlineExam::TYPE_PRACTICE,
                // Must be published: AttemptService::resolveSchedule rejects a
                // draft outright, and this paper exists to be sat immediately.
                'publish_state'           => 'published',
                // Practice is untimed (`is_timed` is derived from the type), but
                // the column is NOT NULL.
                'duration_minutes'        => 0,
                // Practice ignores the window on both the schedule and legacy
                // paths; these satisfy the NOT NULL constraint and give the UI
                // something sane to print.
                'start_time'              => $now,
                'end_time'                => $now->copy()->addYear(),
                'total_marks'             => (int) round($questions->sum(fn (QuestionBank $q) => (float) $q->marks)),
                'passing_marks'           => 0,
                'practice_for_student_id' => $student->id,
                'settings'                => [
                    'practice_instant_feedback' => true,
                    'allow_review'              => true,
                ],
                'meta'                    => [
                    'ad_hoc'       => true,
                    'source'       => 'weak_topics',
                    'topic_ids'    => array_values($topicIds),
                    'generated_at' => $now->toDateTimeString(),
                ],
            ]);

            // No schedule rows: with none, AttemptService falls back to the
            // exam's own class/section columns, which are this student's — and
            // practice short-circuits the window check entirely.
            $section = $exam->sections()->create([
                'school_id' => $exam->school_id,
                'name'      => 'Practice',
                'position'  => 1,
            ]);

            $position = 1;

            foreach ($questions as $question) {
                $exam->examQuestions()->create([
                    'school_id'              => $exam->school_id,
                    'online_exam_section_id' => $section->id,
                    'question_bank_id'       => $question->id,
                    'position'               => $position++,
                    // NULL marks = inherit from the bank, so a later re-tag of
                    // the question's worth follows through.
                    'marks'                  => null,
                    'negative_marks'         => null,
                ]);
            }

            return $exam;
        });
    }
}
