<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Staff;

use App\Http\Controllers\Api\V1\Staff\Concerns\ScopesOnlineExams;
use App\Http\Controllers\Controller;
use App\Models\OnlineExam;
use App\Models\OnlineExamAnswer;
use App\Models\OnlineExamAttempt;
use App\Services\OnlineExam\ExamAnalyticsService;
use App\Services\OnlineExam\ExamGradingService;
use App\Services\OnlineExam\ManualReviewService;
use App\Services\OnlineExam\OnlineExamDashboardService;
use App\Services\OnlineExam\QuestionTypeRegistry;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

/**
 * The teacher's online-exam surface in the staff app: what is happening, how it
 * went, and what still needs marking.
 *
 * Every figure comes from the same services the web panel uses — the module has
 * one definition of eligibility, grading and analytics, and adding a second
 * consumer must not create a second definition. In particular
 * OnlineExamDashboardService already takes `?array $classIds` on every method
 * precisely so a teacher-scoped view is an argument, not a fork.
 */
class OnlineExamController extends Controller
{
    use ScopesOnlineExams;

    public function __construct(
        private readonly OnlineExamDashboardService $dashboard,
        private readonly ManualReviewService $review,
        private readonly ExamAnalyticsService $analytics,
        private readonly ExamGradingService $grading,
        private readonly QuestionTypeRegistry $types,
    ) {
    }

    /** The module's landing screen, narrowed to what this teacher teaches. */
    public function dashboard(Request $request): JsonResponse
    {
        $this->ensureOnlineExamModule($request);

        $classIds = $this->scopedClassIds($request);

        return response()->json([
            'data' => [
                'papers'         => $this->dashboard->paperCounts($classIds),
                'live_now'       => $this->dashboard->liveNow($classIds),
                'pending_review' => $this->dashboard->pendingReview($classIds),
                'question_bank'  => $this->dashboard->questionBank($classIds),
                'low_turnout'    => $this->dashboard->lowTurnout($classIds)->map(fn (array $row) => [
                    'exam_id'   => $row['exam']->id,
                    'title'     => $row['exam']->title,
                    'eligible'  => $row['eligible'],
                    'sat'       => $row['sat'],
                    'missing'   => $row['missing'],
                    'closes_at' => $row['closes_at'],
                ])->values(),
                // Shaped here rather than passed through: the service hands back
                // the OnlineExam model itself, and dumping a model into a mobile
                // payload ships every column the app does not need and breaks
                // the app the day one is renamed.
                'recent_papers'  => $this->dashboard->recentPapers($classIds)->map(fn (array $row) => [
                    'exam_id'        => $row['exam']->id,
                    'title'          => $row['exam']->title,
                    'type'           => $row['exam']->type,
                    'subject'        => $row['exam']->subject->name ?? '—',
                    'is_practice'    => $row['exam']->isPractice(),
                    'students'       => $row['students'],
                    'avg_percentage' => $row['avg_percentage'],
                    'hard_band'      => $row['hard_band'],
                    'hard_accuracy'  => $row['hard_accuracy'],
                ])->values(),
                'practice'       => $this->dashboard->practiceSnapshot($classIds),
                'scoped'         => $classIds !== null,
            ],
        ]);
    }

    /**
     * The paper list, with the same filters as the web screen so a teacher who
     * knows one knows the other.
     */
    public function index(Request $request): JsonResponse
    {
        $this->ensureOnlineExamModule($request);

        $request->validate([
            'search'          => 'nullable|string|max:120',
            'school_class_id' => 'nullable|integer',
            'subject_id'      => 'nullable|integer',
            'kind'            => 'nullable|in:exam,quiz,practice',
            'state'           => 'nullable|in:published,draft',
            'window'          => 'nullable|in:upcoming,open,closed',
            'per_page'        => 'nullable|integer|min:5|max:50',
        ]);

        $now = Carbon::now();

        $query = OnlineExam::query()
            ->catalogue()
            ->with(['subject', 'schoolClass', 'section'])
            ->withCount('examQuestions');

        $this->applyClassScope($query, $this->scopedClassIds($request));

        $query
            ->when($request->filled('search'), fn ($q) => $q->where('title', 'like', '%' . $request->string('search') . '%'))
            ->when($request->filled('school_class_id'), fn ($q) => $q->where('school_class_id', $request->integer('school_class_id')))
            ->when($request->filled('subject_id'), fn ($q) => $q->where('subject_id', $request->integer('subject_id')))
            ->when($request->filled('kind'), fn ($q) => $q->where('type', $request->string('kind')))
            ->when($request->input('state') === 'published', fn ($q) => $q->published())
            ->when($request->input('state') === 'draft', fn ($q) => $q->where('publish_state', 'draft'))
            // Window is derived from the clock, not stored, so it is expressed
            // as date predicates — same as the web list.
            ->when($request->input('window') === 'upcoming', fn ($q) => $q->where('start_time', '>', $now))
            ->when($request->input('window') === 'open', fn ($q) => $q->where('start_time', '<=', $now)->where('end_time', '>=', $now))
            ->when($request->input('window') === 'closed', fn ($q) => $q->where('end_time', '<', $now));

        $papers = $query->latest('start_time')->paginate($request->integer('per_page') ?: 15);

        return response()->json([
            'data' => collect($papers->items())->map(fn (OnlineExam $exam) => $this->paperRow($exam))->all(),
            'meta' => [
                'current_page' => $papers->currentPage(),
                'last_page'    => $papers->lastPage(),
                'total'        => $papers->total(),
            ],
        ]);
    }

    public function show(Request $request, OnlineExam $exam): JsonResponse
    {
        $this->ensureOnlineExamModule($request);
        $this->guardExam($request, $exam);

        $exam->load(['sections.examQuestions.question', 'schedules.targets.schoolClass', 'subject', 'schoolClass', 'section']);

        return response()->json([
            'data' => $this->paperRow($exam) + [
                'instructions_html' => $exam->instructions_html,
                'sections'          => $exam->sections->map(fn ($section) => [
                    'id'             => $section->id,
                    'name'           => $section->name,
                    'position'       => $section->position,
                    'question_count' => $section->examQuestions->count(),
                ])->values(),
                'schedules'         => $exam->schedules->map(fn ($schedule) => [
                    'id'         => $schedule->id,
                    'title'      => $schedule->title,
                    'starts_at'  => $schedule->starts_at,
                    'ends_at'    => $schedule->ends_at,
                    'is_active'  => (bool) $schedule->is_active,
                    'state'      => $schedule->windowState(),
                    'targets'    => $schedule->targets->map(fn ($t) => [
                        'id'              => $t->id,
                        'school_class_id' => $t->school_class_id,
                        'section_id'      => $t->section_id,
                        'label'           => $t->schoolClass->name ?? '—',
                    ])->values(),
                ])->values(),
                'pending_review'    => $this->review->pendingCountForExam($exam),
            ],
        ]);
    }

    /** Who sat it and how they did. */
    public function results(Request $request, OnlineExam $exam): JsonResponse
    {
        $this->ensureOnlineExamModule($request);
        $this->guardExam($request, $exam);

        $attempts = $exam->attempts()
            ->with('student')
            ->orderByDesc('percentage')
            ->get()
            ->map(fn (OnlineExamAttempt $attempt) => [
                'attempt_id'   => $attempt->id,
                'student_id'   => $attempt->student_id,
                'student'      => $attempt->student?->full_name ?? '—',
                'attempt_no'   => $attempt->attempt_number,
                'score'        => $attempt->score,
                'max_score'    => $attempt->max_score,
                'percentage'   => $attempt->percentage,
                'status'       => $attempt->status,
                'result'       => $attempt->result_status,
                'submitted_at' => $attempt->attempt_ended_at,
            ]);

        return response()->json(['data' => $attempts]);
    }

    /** Item analysis, the topic × band heatmap and the leaderboard. */
    public function analytics(Request $request, OnlineExam $exam): JsonResponse
    {
        $this->ensureOnlineExamModule($request);
        $this->guardExam($request, $exam);

        return response()->json([
            'data' => [
                'items'       => $this->analytics->itemAnalysis($exam),
                'heatmap'     => $this->analytics->topicBandHeatmap($exam),
                'leaderboard' => $this->analytics->leaderboard($exam),
            ],
        ]);
    }

    // ── marking ──────────────────────────────────────────────────────────────

    /**
     * Everything waiting on a human, across every paper in scope.
     *
     * This is the reason the module belongs on a phone at all: written answers
     * hold a whole paper in `submitted_pending_review`, and marking them is a
     * queue of small self-contained tasks.
     */
    public function reviewQueue(Request $request): JsonResponse
    {
        $this->ensureOnlineExamModule($request);

        $query = OnlineExam::query()->catalogue()->with(['subject', 'schoolClass']);
        $this->applyClassScope($query, $this->scopedClassIds($request));

        $rows = $query->get()
            ->map(function (OnlineExam $exam) {
                $pending = $this->review->pendingCountForExam($exam);

                if ($pending === 0) {
                    return null;
                }

                return [
                    'exam_id'       => $exam->id,
                    'title'         => $exam->title,
                    'subject'       => $exam->subject->name ?? '—',
                    'class'         => $exam->schoolClass->name ?? '—',
                    'pending'       => $pending,
                    'attempts'      => $this->review->pendingAttempts($exam)->map(fn (array $row) => [
                        'attempt_id' => $row['attempt']->id,
                        'student'    => $row['attempt']->student?->full_name ?? '—',
                        'pending'    => $row['pending'],
                    ])->values(),
                ];
            })
            ->filter()
            ->sortByDesc('pending')
            ->values();

        return response()->json([
            'data'  => $rows,
            'total' => $rows->sum('pending'),
        ]);
    }

    /** The answers on one attempt that need a mark. */
    public function attemptReview(Request $request, OnlineExamAttempt $attempt): JsonResponse
    {
        $this->ensureOnlineExamModule($request);
        $this->guardExam($request, $attempt->exam);

        $answers = $this->review->pendingAnswers($attempt)->map(fn (array $row) => [
            'answer_id'     => $row['answer']->id,
            'question_id'   => $row['question']->id,
            'question'      => $row['question']->question,
            'question_type' => $row['question']->question_type,
            'type_label'    => $this->types->for($row['question'])->label(),
            'response'      => $row['response'],
            'max_marks'     => $row['max'],
            // Safe here and nowhere near a student: the rubric is the teacher's
            // own model answer.
            'rubric'        => $row['rubric'],
        ]);

        return response()->json([
            'data' => [
                'attempt_id' => $attempt->id,
                'student'    => $attempt->student?->full_name ?? '—',
                'exam_id'    => $attempt->online_exam_id,
                'exam'       => $attempt->exam?->title,
                'score'      => $attempt->score,
                'max_score'  => $attempt->max_score,
                'answers'    => $answers,
            ],
        ]);
    }

    /**
     * Award marks to one answer.
     *
     * ManualReviewService::award() clamps to the question's value on this paper
     * and recomputes the attempt with `recomputeTotals` — NEVER `gradeAttempt`,
     * which re-runs the type grader and resets subjective answers to pending,
     * wiping the award that was just made. That invariant has a test on the web
     * side; this controller must not reintroduce it by grading here.
     */
    public function award(Request $request, OnlineExamAttempt $attempt): JsonResponse
    {
        $this->ensureOnlineExamModule($request);
        $this->guardExam($request, $attempt->exam);

        $validated = $request->validate([
            'answer_id' => 'required|integer',
            'marks'     => 'required|numeric|min:0',
            'comment'   => 'nullable|string|max:1000',
        ]);

        $answer = OnlineExamAnswer::where('online_exam_attempt_id', $attempt->id)
            ->findOrFail($validated['answer_id']);

        $updated = $this->review->award(
            $answer,
            (float) $validated['marks'],
            $validated['comment'] ?? null,
            $request->user()->id
        );

        $remaining = $this->review->pendingAnswers($updated)->count();

        return response()->json([
            'data' => [
                'attempt_id' => $updated->id,
                'score'      => $updated->score,
                'max_score'  => $updated->max_score,
                'percentage' => $updated->percentage,
                'status'     => $updated->status,
                'remaining'  => $remaining,
            ],
            'message' => $remaining === 0
                ? 'Marked. This attempt is complete.'
                : 'Marked. ' . $remaining . ' left on this attempt.',
        ]);
    }

    // ── internals ────────────────────────────────────────────────────────────

    /** @return array<string, mixed> */
    private function paperRow(OnlineExam $exam): array
    {
        return [
            'id'              => $exam->id,
            'title'           => $exam->title,
            'type'            => $exam->type,
            'publish_state'   => $exam->publish_state ?? 'published',
            'is_published'    => $exam->isPublished(),
            'window_state'    => $exam->windowState(),
            'class'           => $exam->schoolClass->name ?? '—',
            'section'         => $exam->section->name ?? null,
            'subject'         => $exam->subject->name ?? '—',
            'school_class_id' => $exam->school_class_id,
            'subject_id'      => $exam->subject_id,
            // Practice papers obey no window and no clock; printing a duration
            // and a deadline for them is the web list's old bug.
            'is_timed'        => !$exam->isPractice(),
            'duration'        => $exam->isPractice() ? null : $exam->duration_minutes,
            'start_time'      => $exam->isPractice() ? null : $exam->start_time,
            'end_time'        => $exam->isPractice() ? null : $exam->end_time,
            'total_marks'     => $exam->total_marks,
            'question_count'  => $exam->exam_questions_count ?? $exam->examQuestions()->count(),
        ];
    }
}
