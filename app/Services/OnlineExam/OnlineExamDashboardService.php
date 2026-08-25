<?php

declare(strict_types=1);

namespace App\Services\OnlineExam;

use App\Models\OnlineExam;
use App\Models\OnlineExamAnswer;
use App\Models\OnlineExamAttempt;
use App\Models\OnlineExamPracticeProgress;
use App\Models\QuestionBank;
use App\Models\QuestionTopic;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Every number on the Online Exams dashboard.
 *
 * The module had no landing page: the sidebar dropped a teacher straight into a
 * table of papers, so nothing surfaced the work waiting on them (unmarked
 * written answers, a question whose key is probably wrong, a paper still in
 * draft) and nothing showed what the bank actually contains.
 *
 * Each method is one aggregate and is safe to call independently, so a slow
 * panel can be dropped from the page without touching the rest. Everything is
 * tenant-scoped through the models' global scope; `$classIds` is the extension
 * point for a teacher-scoped view later — pass the classes they teach and every
 * figure narrows with no other change.
 */
class OnlineExamDashboardService
{
    public function __construct(private readonly ManualReviewService $review)
    {
    }

    /** Papers by state, plus the ones about to close. */
    public function paperCounts(?array $classIds = null): array
    {
        $base = fn () => $this->exams($classIds);

        $closingSoon = $base()
            ->where('publish_state', 'published')
            ->where('type', '!=', OnlineExam::TYPE_PRACTICE)
            ->whereNotNull('end_time')
            ->whereBetween('end_time', [now(), now()->addDays(7)])
            ->count();

        return [
            'published'    => $base()->where('publish_state', 'published')->count(),
            'draft'        => $base()->where('publish_state', '!=', 'published')->count(),
            'closing_soon' => $closingSoon,
            'by_type'      => $base()
                ->where('publish_state', 'published')
                ->select('type', DB::raw('COUNT(*) as total'))
                ->groupBy('type')
                ->pluck('total', 'type')
                ->all(),
        ];
    }

    /**
     * Sittings open right now. `last_activity_at` is the honest signal — an
     * attempt someone abandoned days ago is still `in-progress` in the table
     * and would otherwise inflate this into a meaningless number.
     */
    public function liveNow(?array $classIds = null, int $withinMinutes = 30): array
    {
        $attempts = OnlineExamAttempt::query()
            ->whereIn('status', [OnlineExamAttempt::STATUS_IN_PROGRESS, OnlineExamAttempt::STATUS_PAUSED])
            ->where('last_activity_at', '>=', now()->subMinutes($withinMinutes))
            ->whereIn('online_exam_id', $this->exams($classIds)->select('id'));

        return [
            'students' => (clone $attempts)->count(),
            'papers'   => (clone $attempts)->distinct()->count('online_exam_id'),
        ];
    }

    /**
     * Written answers parked for a human, and which papers they sit on. This is
     * the one queue where inaction leaves a student's result stuck reading
     * "pending review" indefinitely.
     */
    public function pendingReview(?array $classIds = null): array
    {
        $answers = OnlineExamAnswer::query()
            ->where('review_status', OnlineExamAnswer::REVIEW_PENDING)
            ->whereHas('attempt', fn ($q) => $q->whereIn(
                'online_exam_id', $this->exams($classIds)->select('id')
            ));

        $papers = OnlineExamAttempt::query()
            ->whereIn('online_exam_id', $this->exams($classIds)->select('id'))
            ->where('status', OnlineExamAttempt::STATUS_PENDING_REVIEW)
            ->distinct()
            ->count('online_exam_id');

        return ['answers' => (clone $answers)->count(), 'papers' => $papers];
    }

    /** What the bank holds: size, spread across types and difficulty bands. */
    public function questionBank(?array $classIds = null): array
    {
        $base = function () use ($classIds) {
            $q = QuestionBank::query()->where('is_active', true);

            return $classIds === null ? $q : $q->whereIn('school_class_id', $classIds);
        };

        return [
            'total'      => $base()->count(),
            'topics'     => $base()->whereNotNull('question_topic_id')->distinct()->count('question_topic_id'),
            'by_type'    => $base()->select('question_type', DB::raw('COUNT(*) as total'))
                ->groupBy('question_type')->orderByDesc('total')->pluck('total', 'question_type')->all(),
            'by_band'    => $base()->select('difficulty', DB::raw('COUNT(*) as total'))
                ->groupBy('difficulty')->pluck('total', 'difficulty')->all(),
            // Calibration's red flag: an item the strongest students get wrong
            // more often than the weakest, which usually means a bad key.
            'suspect'    => $base()->where('calibration_state', 'suspect')->count(),
        ];
    }

    /**
     * Open papers a lot of the class has not sat yet, worst turnout first.
     *
     * Eligibility is the paper's own class+section roster, which is what the
     * legacy pipeline targets. Papers with schedules aimed elsewhere will read
     * approximately here — good enough to prompt a chase, not a report.
     *
     * @return Collection<int, array<string, mixed>>
     */
    public function lowTurnout(?array $classIds = null, int $limit = 3): Collection
    {
        $open = $this->exams($classIds)
            ->where('publish_state', 'published')
            ->where('type', '!=', OnlineExam::TYPE_PRACTICE)
            ->where(fn ($q) => $q->whereNull('end_time')->orWhere('end_time', '>=', now()))
            ->where(fn ($q) => $q->whereNull('start_time')->orWhere('start_time', '<=', now()))
            ->get();

        if ($open->isEmpty()) {
            return collect();
        }

        $sat = OnlineExamAttempt::query()
            ->whereIn('online_exam_id', $open->pluck('id'))
            ->select('online_exam_id', DB::raw('COUNT(DISTINCT student_id) as students'))
            ->groupBy('online_exam_id')
            ->pluck('students', 'online_exam_id');

        return $open
            ->map(function (OnlineExam $exam) use ($sat) {
                // Sections outlive the year they were made in, so this counted
                // every cohort that ever sat in one. Scope to the exam's own
                // session and to students still on the roll.
                $eligible = \App\Models\Student::whereOnRoster($exam->academic_session_id)
                    ->whereHas('sessions', fn ($q) => $q
                        ->where('academic_session_id', $exam->academic_session_id)
                        ->where('school_class_id', $exam->school_class_id)
                        ->where('section_id', $exam->section_id))
                    ->count();

                $done = (int) ($sat[$exam->id] ?? 0);

                return [
                    'exam'      => $exam,
                    'eligible'  => $eligible,
                    'sat'       => $done,
                    'missing'   => max(0, $eligible - $done),
                    'closes_at' => $exam->end_time,
                ];
            })
            ->filter(fn (array $row) => $row['missing'] > 0)
            ->sortByDesc('missing')
            ->take($limit)
            ->values();
    }

    /**
     * The latest papers with the numbers a teacher actually asks for: how many
     * sat it, the average, and how the class did on the hardest band — the line
     * that separates "they did fine" from "they collapsed on the hard half".
     *
     * @return Collection<int, array<string, mixed>>
     */
    public function recentPapers(?array $classIds = null, int $limit = 5): Collection
    {
        $exams = $this->exams($classIds)
            ->where('publish_state', 'published')
            ->with('subject')
            ->latest('start_time')
            ->take($limit)
            ->get();

        if ($exams->isEmpty()) {
            return collect();
        }

        $stats = OnlineExamAttempt::query()
            ->whereIn('online_exam_id', $exams->pluck('id'))
            ->select(
                'online_exam_id',
                DB::raw('COUNT(DISTINCT student_id) as students'),
                DB::raw('AVG(percentage) as avg_percentage')
            )
            ->groupBy('online_exam_id')
            ->get()
            ->keyBy('online_exam_id');

        $hardest = $this->hardestBand();
        $bandRows = $hardest === null ? collect() : $this->bandAccuracy($exams->pluck('id')->all(), $hardest);

        return $exams->map(function (OnlineExam $exam) use ($stats, $bandRows, $hardest) {
            $row = $stats->get($exam->id);

            return [
                'exam'           => $exam,
                'students'       => (int) ($row->students ?? 0),
                'avg_percentage' => $row?->avg_percentage !== null ? (int) round((float) $row->avg_percentage) : null,
                'hard_band'      => $hardest,
                'hard_accuracy'  => $bandRows[$exam->id] ?? null,
            ];
        });
    }

    /**
     * A snapshot of adaptive practice across the school.
     *
     * Deliberately no "most improved": practice progress stores running totals,
     * not snapshots, so there is no earlier value to compare against. Inventing
     * one from `updated_at` would be a guess dressed as a metric.
     */
    public function practiceSnapshot(?array $classIds = null): array
    {
        $progress = OnlineExamPracticeProgress::query()
            ->when($classIds !== null, fn ($q) => $q->whereIn(
                'question_bank_id',
                QuestionBank::query()->whereIn('school_class_id', $classIds)->select('id')
            ));

        $totals = (clone $progress)
            ->select(
                DB::raw('COUNT(DISTINCT student_id) as students'),
                DB::raw('COALESCE(SUM(seen_count), 0) as answers'),
                DB::raw('COALESCE(SUM(correct_count), 0) as correct')
            )
            ->first();

        $students = (int) ($totals->students ?? 0);

        if ($students === 0) {
            return ['students' => 0, 'answers' => 0, 'accuracy' => null, 'weakest' => null, 'struggling' => 0];
        }

        $answers = (int) ($totals->answers ?? 0);
        $correct = (int) ($totals->correct ?? 0);

        // Weakest topic school-wide, over topics with enough attempts to mean
        // something — a topic seen three times can sit at 0% by accident.
        //
        // Rolled up to reporting level before that threshold is applied, not
        // after: sub-topics split the same syllabus across more rows, so a
        // school that tags finely would push every row under ten attempts and
        // this card would go blank exactly on the banks with the most detail.
        $perTopic = (clone $progress)
            ->whereNotNull('question_topic_id')
            ->select(
                'question_topic_id',
                DB::raw('SUM(seen_count) as seen'),
                DB::raw('SUM(correct_count) as correct')
            )
            ->groupBy('question_topic_id')
            ->get();

        $topics = QuestionTopic::with('parent')
            ->whereIn('id', $perTopic->pluck('question_topic_id')->all())
            ->get()
            ->keyBy('id');

        $weakest = $perTopic
            ->groupBy(fn ($row) => $topics->get($row->question_topic_id)?->rollupId()
                ?? (int) $row->question_topic_id)
            ->map(fn ($group, $topicId) => [
                'topic_id' => (int) $topicId,
                'seen'     => (int) $group->sum('seen'),
                'correct'  => (int) $group->sum('correct'),
            ])
            ->filter(fn ($row) => $row['seen'] >= 10)
            ->map(fn ($row) => $row + [
                'accuracy' => $row['seen'] > 0 ? round($row['correct'] / $row['seen'] * 100) : 0,
            ])
            ->sortBy('accuracy')
            ->first();

        if ($weakest) {
            $topic = $topics->get($weakest['topic_id']) ?? QuestionTopic::with('parent')->find($weakest['topic_id']);
            $weakest['topic'] = $topic?->fullName() ?? 'Untagged';
        }

        // Students whose overall practice accuracy is under 40% — the list a
        // teacher would want to act on.
        $struggling = (clone $progress)
            ->select('student_id', DB::raw('SUM(seen_count) as seen'), DB::raw('SUM(correct_count) as correct'))
            ->groupBy('student_id')
            ->havingRaw('SUM(seen_count) >= 10 AND (SUM(correct_count) / SUM(seen_count)) < 0.4')
            ->get()
            ->count();

        return [
            'students'   => $students,
            'answers'    => $answers,
            'accuracy'   => $answers > 0 ? round($correct / $answers * 100) : null,
            'weakest'    => $weakest,
            'struggling' => $struggling,
        ];
    }

    // ── internals ────────────────────────────────────────────────────────────

    /**
     * Every paper figure on this dashboard flows through here, which is also
     * what keeps ad-hoc practice sets out of all of them: they are per-student
     * scratch papers, and counting them would inflate "live papers" and the
     * bank composition with work no teacher ever set.
     *
     * @return \Illuminate\Database\Eloquent\Builder<OnlineExam>
     */
    private function exams(?array $classIds): \Illuminate\Database\Eloquent\Builder
    {
        $query = OnlineExam::query()->catalogue();

        return $classIds === null ? $query : $query->whereIn('school_class_id', $classIds);
    }

    /** The top rung of the school's difficulty ladder, whatever it is called. */
    private function hardestBand(): ?string
    {
        $keys = app(DifficultyRegistry::class)->keys();

        return $keys === [] ? null : (string) end($keys);
    }

    /**
     * Per-paper accuracy on one difficulty band, in a single grouped query.
     *
     * @param  array<int, int> $examIds
     * @return Collection<int, int>
     */
    private function bandAccuracy(array $examIds, string $band): Collection
    {
        return OnlineExamAnswer::query()
            ->join('online_exam_attempts', 'online_exam_answers.online_exam_attempt_id', '=', 'online_exam_attempts.id')
            ->join('question_banks', 'online_exam_answers.question_bank_id', '=', 'question_banks.id')
            ->whereIn('online_exam_attempts.online_exam_id', $examIds)
            ->where('question_banks.difficulty', $band)
            ->select(
                'online_exam_attempts.online_exam_id as exam_id',
                DB::raw('COUNT(*) as total'),
                DB::raw('SUM(CASE WHEN online_exam_answers.is_correct = 1 THEN 1 ELSE 0 END) as correct')
            )
            ->groupBy('online_exam_attempts.online_exam_id')
            ->get()
            ->mapWithKeys(fn ($row) => [
                (int) $row->exam_id => $row->total > 0 ? (int) round($row->correct / $row->total * 100) : 0,
            ]);
    }
}
