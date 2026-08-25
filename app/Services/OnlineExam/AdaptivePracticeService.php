<?php

declare(strict_types=1);

namespace App\Services\OnlineExam;

use App\Models\OnlineExamPracticeProgress;
use App\Models\OnlineExamTopicBand;
use App\Models\QuestionBank;
use App\Models\Student;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Adaptive practice — the §3.4f ladder.
 *
 * No ML, no IRT: a weighted picker over per-question practice history plus the
 * difficulty ordinal, deliberately simple enough to explain to a parent.
 *
 *   record()        after each graded practice answer: update the student's
 *                   history for that question AND step the topic's ladder — two
 *                   correct in a row at a band steps up, two wrong steps down.
 *   nextQuestion()  pick the next question from a pool: at the student's current
 *                   band for its topic, preferring unseen, then wrong-before,
 *                   never a question mastered in the last N days.
 *   topicMastery()  the per-topic strengths/weaknesses report.
 *
 * The ladder streak lives on the topic-band row (not the per-question row): a
 * run is a property of "this topic at this band", not of one question.
 */
class AdaptivePracticeService
{
    /** A question mastered within this many days is not served again. */
    private const MASTERED_COOLDOWN_DAYS = 3;

    public function __construct(
        private readonly DifficultyRegistry $difficulty,
    ) {
    }

    /**
     * Fold one graded practice answer into the student's history and the topic
     * ladder. Idempotent per call — each answer is recorded once by the caller.
     */
    public function record(Student $student, QuestionBank $question, bool $isCorrect): void
    {
        $progress = OnlineExamPracticeProgress::firstOrNew([
            'student_id'       => $student->id,
            'question_bank_id' => $question->id,
        ]);

        $progress->school_id ??= $question->school_id;
        $progress->question_topic_id = $question->question_topic_id;
        $progress->difficulty = $question->difficulty;
        $progress->seen_count = (int) $progress->seen_count + 1;
        $progress->correct_count = (int) $progress->correct_count + ($isCorrect ? 1 : 0);
        $progress->streak = $this->nextStreak((int) $progress->streak, $isCorrect);
        $progress->last_seen_at = Carbon::now();
        // Plain observed accuracy — the number a parent can check by counting.
        $progress->mastery = round($progress->correct_count / max(1, $progress->seen_count) * 100, 2);
        $progress->save();

        // The ladder only moves within a tagged topic; an untopiced question
        // still counts toward mastery but has no ladder to climb.
        if ($question->question_topic_id !== null) {
            $this->stepLadder($student, (int) $question->question_topic_id, $question->school_id, $isCorrect);
        }
    }

    /**
     * The band the student is currently being served for a topic, creating the
     * ladder row at the middle rung the first time (so it has room to move both
     * ways). Returns the band key.
     */
    public function currentBand(Student $student, int $topicId, ?int $schoolId = null): string
    {
        $schoolId ??= $student->school_id;
        $band = $this->bandRow($student, $topicId, $schoolId);

        return $band->current_difficulty ?? $this->difficulty->default($schoolId);
    }

    /**
     * Pick the next question a student should practise from a pool.
     *
     * When the pool spans topics, the band is resolved per question against that
     * question's own topic ladder, so a student strong in Algebra but weak in
     * Geometry gets hard algebra and easy geometry in the same set.
     *
     * @param Collection<int, QuestionBank> $pool
     */
    public function nextQuestion(Student $student, Collection $pool, ?int $topicScope = null): ?QuestionBank
    {
        if ($pool->isEmpty()) {
            return null;
        }

        $progress = OnlineExamPracticeProgress::where('student_id', $student->id)
            ->whereIn('question_bank_id', $pool->pluck('id'))
            ->get()
            ->keyBy('question_bank_id');

        // Resolve each topic's current band once.
        $bandByTopic = [];
        $bandFor = function (?int $topicId, ?int $schoolId) use ($student, &$bandByTopic): ?string {
            if ($topicId === null) {
                return null; // untopiced questions are not band-filtered
            }
            return $bandByTopic[$topicId] ??= $this->currentBand($student, $topicId, $schoolId);
        };

        $scored = $pool
            ->map(function (QuestionBank $q) use ($progress, $bandFor) {
                $band = $bandFor($q->question_topic_id, $q->school_id);
                $p = $progress->get($q->id);

                return ['q' => $q, 'weight' => $this->weight($q, $p, $band)];
            })
            ->filter(fn ($row) => $row['weight'] > 0)
            ->sortByDesc('weight')
            ->values();

        if ($scored->isEmpty()) {
            return null;
        }

        // Break ties among the best-weighted candidates at random, so a student
        // repeating a set does not get the identical sequence every time.
        $top = $scored->first()['weight'];

        return $scored->filter(fn ($r) => $r['weight'] === $top)->random()['q'];
    }

    /**
     * The student's per-topic mastery — the strengths/weaknesses report and the
     * "practice my weak topics" entry point's data source.
     *
     * Reported at topic level: a sub-topic's attempts are counted under its
     * parent topic (QuestionTopic::rollupId()). The ladder still runs per
     * sub-topic, so finer tagging still sharpens which question comes next —
     * but a report that split every sub-topic into its own row would be a page
     * of three-attempt percentages, and a mastery figure over three attempts is
     * noise. `topic_ids` carries the leaves so a caller that wants to *serve*
     * questions can still target them.
     *
     * @return Collection<int, array<string, mixed>>
     */
    public function topicMastery(Student $student): Collection
    {
        $rows = OnlineExamPracticeProgress::where('student_id', $student->id)
            ->whereNotNull('question_topic_id')
            // `topic.parent` is what lets rollupId() see a sub-topic as one;
            // without it every row reports as itself and nothing groups.
            ->with('question.topic.parent')
            ->get()
            ->groupBy(fn ($row) => $row->question?->topic?->rollupId() ?? (int) $row->question_topic_id);

        $bands = OnlineExamTopicBand::where('student_id', $student->id)->get()->keyBy('question_topic_id');

        return $rows->map(function (Collection $group, $topicId) use ($student, $bands) {
            $seen = $group->sum('seen_count');
            $correct = $group->sum('correct_count');
            $leafIds = $group->pluck('question_topic_id')->map(fn ($id) => (int) $id)->unique()->values();

            // A rolled-up topic has one ladder per sub-topic. Report the lowest
            // rung of them — the honest answer to "where is this student on
            // this topic" is the rung they are still stuck on, not the best one
            // they have reached on some corner of it.
            $band = $leafIds
                ->map(fn (int $id) => $bands->get($id))
                ->filter()
                ->sortBy('ordinal')
                ->first();

            $topic = $group->first()->question?->topic;

            return [
                'topic_id'      => (int) $topicId,
                // The leaves behind this row, for generating practice against it.
                'topic_ids'     => $leafIds->all(),
                // The group is keyed by the reporting topic, but the row we
                // sample is whichever leaf came first — so name the parent
                // unless that leaf IS the reporting topic.
                'topic'         => $topic
                    ? ((int) $topic->id === (int) $topicId
                        ? $topic->name
                        : ($topic->parent?->name ?? $topic->name))
                    : 'Untagged',
                'questions'     => $group->count(),
                'seen'          => (int) $seen,
                'correct'       => (int) $correct,
                'mastery'       => $seen > 0 ? round($correct / $seen * 100, 1) : 0.0,
                'current_band'  => $band
                    ? $this->difficulty->label($band->current_difficulty, $student->school_id)
                    : null,
            ];
        })->sortBy('mastery')->values();
    }

    // ── internals ─────────────────────────────────────────────────────────────

    /**
     * Move the topic ladder: two correct in a row steps up an ordinal, two wrong
     * steps down, and the run resets so a step needs a fresh pair — not a slow
     * drift after one lucky answer.
     */
    private function stepLadder(Student $student, int $topicId, ?int $schoolId, bool $isCorrect): void
    {
        $schoolId ??= $student->school_id;
        $band = $this->bandRow($student, $topicId, $schoolId);

        $streak = $this->nextStreak((int) $band->streak, $isCorrect);
        $current = $band->current_difficulty ?? $this->difficulty->default($schoolId);

        if ($streak >= 2) {
            $current = $this->difficulty->next($current, $schoolId);
            $streak = 0;
        } elseif ($streak <= -2) {
            $current = $this->difficulty->previous($current, $schoolId);
            $streak = 0;
        }

        $band->current_difficulty = $current;
        $band->ordinal = $this->difficulty->ordinal($current, $schoolId);
        $band->streak = $streak;
        $band->save();
    }

    private function bandRow(Student $student, int $topicId, ?int $schoolId): OnlineExamTopicBand
    {
        $schoolId ??= $student->school_id;

        $band = OnlineExamTopicBand::firstOrNew([
            'student_id'        => $student->id,
            'question_topic_id' => $topicId,
        ]);

        if (!$band->exists) {
            $default = $this->difficulty->default($schoolId);
            $band->school_id = $schoolId;
            $band->current_difficulty = $default;
            $band->ordinal = $this->difficulty->ordinal($default, $schoolId);
            $band->streak = 0;
            $band->save();
        }

        return $band;
    }

    /** +ve run of correct, -ve run of wrong; a switch resets to ±1. */
    private function nextStreak(int $streak, bool $isCorrect): int
    {
        if ($isCorrect) {
            return $streak >= 0 ? $streak + 1 : 1;
        }

        return $streak <= 0 ? $streak - 1 : -1;
    }

    /**
     * How much this question wants serving now.
     *  0  — off-band, or mastered within the cooldown (skip)
     *  3  — never seen
     *  2  — seen and got wrong before (its own review)
     *  1  — seen and correct, but past the cooldown
     */
    private function weight(QuestionBank $question, ?OnlineExamPracticeProgress $p, ?string $band): int
    {
        // Off the current band for its topic — not now. (No band = untopiced,
        // always eligible.)
        if ($band !== null && (string) $question->difficulty !== $band) {
            return 0;
        }

        if ($p === null || (int) $p->seen_count === 0) {
            return 3;
        }

        $mastered = (int) $p->correct_count === (int) $p->seen_count && (int) $p->streak > 0;

        if ($mastered && $p->last_seen_at && $p->last_seen_at->gt(Carbon::now()->subDays(self::MASTERED_COOLDOWN_DAYS))) {
            return 0;
        }

        // Ever wrong on it → prioritise the review over a merely-old correct.
        return $p->correct_count < $p->seen_count ? 2 : 1;
    }
}
