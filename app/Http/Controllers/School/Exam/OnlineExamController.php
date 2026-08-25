<?php

namespace App\Http\Controllers\School\Exam;

use App\Http\Controllers\Controller;
use App\Models\AcademicSession;
use App\Models\OnlineExam;
use App\Models\OnlineExamAttempt;
use App\Models\QuestionBank;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\Subject;
use App\Models\OnlineExamAnswer;
use App\Services\OnlineExam\DifficultyCalibrationService;
use App\Services\OnlineExam\ExamAnalyticsService;
use App\Services\OnlineExam\ExamGradingService;
use App\Services\OnlineExam\ExamResultPresenter;
use App\Services\OnlineExam\ManualReviewService;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;

class OnlineExamController extends Controller
{
    public function __construct(
        private readonly ExamResultPresenter $results,
        private readonly ExamGradingService $grading,
        private readonly DifficultyCalibrationService $calibration,
        private readonly ManualReviewService $review,
        private readonly ExamAnalyticsService $analytics,
    ) {
    }

    /**
     * Display a listing of the online exams.
     */
    public function index(Request $request)
    {
        Gate::authorize('viewAny', OnlineExam::class);

        $showAll = $request->query('session') === 'all';

        // Exams now carry academic_session_id, so scoping is a direct match
        // rather than the start_time date-window guess (Recipe B) this used
        // before. Falls back to the window for any row the backfill could not
        // place — a paper scheduled outside every session's date range.
        $window = $showAll ? null : \App\Support\AcademicContext::effectiveWindow();
        $sessionId = $showAll ? null : \App\Support\AcademicContext::effectiveId();

        $query = OnlineExam::with('section.schoolClass', 'subject')
            // A teacher's paper list is the school's catalogue. Ad-hoc practice
            // sets belong to one student and would otherwise arrive here by the
            // thousand.
            ->catalogue()
            ->when($sessionId || $window, function ($q) use ($sessionId, $window) {
                $q->where(function ($inner) use ($sessionId, $window) {
                    if ($sessionId) {
                        $inner->where('academic_session_id', $sessionId);
                    }

                    if ($window) {
                        $inner->orWhere(function ($legacy) use ($window) {
                            $legacy->whereNull('academic_session_id')
                                ->whereBetween('start_time', $window);
                        });
                    }
                });
            });

        // Filtering and paging happen in SQL. This list used to load every paper
        // and hand the lot to a client-side DataTable, which is fine at 12 rows
        // and unusable at a thousand — the browser held the entire table and the
        // only way to find anything was to scroll or free-text search it.
        $filters = [
            'q'       => trim((string) $request->query('q', '')),
            'class'   => $request->query('class'),
            'section' => $request->query('section'),
            'subject' => $request->query('subject'),
            'type'    => $request->query('type'),
            'state'   => $request->query('state'),   // published | draft
            'window'  => $request->query('window'),  // upcoming | active | completed
        ];

        $query
            ->when($filters['q'] !== '', fn ($q) => $q->where('title', 'like', '%' . $filters['q'] . '%'))
            ->when($filters['class'], fn ($q, $id) => $q->where('school_class_id', $id))
            ->when($filters['section'], fn ($q, $id) => $q->where('section_id', $id))
            ->when($filters['subject'], fn ($q, $id) => $q->where('subject_id', $id))
            ->when($filters['type'], fn ($q, $type) => $q->where('type', $type))
            ->when($filters['state'] === 'published', fn ($q) => $q->where('publish_state', 'published'))
            ->when($filters['state'] === 'draft', fn ($q) => $q->where('publish_state', '!=', 'published'));

        // The window states are derived from the clock, so they are expressed as
        // date predicates rather than a column.
        $now = now();
        $query
            ->when($filters['window'] === 'upcoming', fn ($q) => $q->where('start_time', '>', $now))
            ->when($filters['window'] === 'active', fn ($q) => $q->where('start_time', '<=', $now)
                ->where(fn ($inner) => $inner->whereNull('end_time')->orWhere('end_time', '>=', $now)))
            ->when($filters['window'] === 'completed', fn ($q) => $q->whereNotNull('end_time')
                ->where('end_time', '<', $now));

        $sortable = ['start_time', 'title', 'created_at', 'duration_minutes'];
        $sort = in_array($request->query('sort'), $sortable, true) ? $request->query('sort') : 'start_time';
        $dir = $request->query('dir') === 'asc' ? 'asc' : 'desc';

        $exams = $query->orderBy($sort, $dir)
            ->paginate((int) $request->query('per_page', 20))
            ->withQueryString();

        $classes = SchoolClass::orderedByLevel()->get();
        // Subjects follow the class filter (like sections below): when a class
        // is chosen, list only that class's subjects instead of every subject
        // in the school. Globals (subjects with no class link) always show.
        $subjects = Subject::orderBy('name')->get();
        if ($filters['class']) {
            $map = Subject::classMembershipMap();
            $cid = (int) $filters['class'];
            $keep = (int) $filters['subject']; // never hide the active selection
            $subjects = $subjects->filter(
                fn ($s) => $s->id === $keep || in_array($cid, $map[$s->id] ?? [], true)
            )->values();
        }
        // Sections only for the class being filtered on — the full list across
        // every class would be a meaningless dropdown.
        $sections = $filters['class']
            ? Section::where('school_class_id', $filters['class'])->orderBy('name')->get()
            : collect();

        return view('school.exams.online_exam.index', compact(
            'exams', 'showAll', 'classes', 'subjects', 'sections', 'filters', 'sort', 'dir'
        ));
    }

    /**
     * Start a new paper.
     *
     * This used to render a single legacy form — title, window, marks and a flat
     * checkbox list of questions — which could not express anything the module
     * gained in P2: sections, settings, difficulty blueprints, schedules, or the
     * three delivery modes. A paper built there was born crippled.
     *
     * Creation now goes through Quick Setup (the drawer on the index) which
     * scaffolds a draft and drops the author straight into the 5-step builder.
     * The old view is no longer routed to; `?new=1` opens the drawer on arrival.
     */
    public function create()
    {
        Gate::authorize('create', OnlineExam::class);

        return redirect()->route('school.online-exam.manage-exams.index', ['new' => 1]);
    }

    /**
     * Store a newly created online exam.
     */
    public function store(Request $request)
    {
        Gate::authorize('create', OnlineExam::class);

        $validated = $request->validate([
            'title'            => 'required|string|max:255',
            'school_class_id'  => 'required|exists:school_classes,id',
            'section_id'       => 'required|exists:sections,id',
            'subject_id'       => 'required|exists:subjects,id',
            'duration_minutes' => 'required|integer|min:1',
            'start_time'       => 'required|date',
            'end_time'         => 'required|date|after:start_time',
            'passing_marks'    => 'required|integer|min:0',
            'questions'        => 'required|array|min:1',
            'questions.*'      => 'exists:question_banks,id',
        ]);

        try {
            $exam = DB::transaction(function () use ($validated) {
                $questions = QuestionBank::whereIn('id', $validated['questions'])->get();

                $exam = OnlineExam::create($validated + [
                    'total_marks'         => (float) $questions->sum('marks'),
                    'type'                => OnlineExam::TYPE_EXAM,
                    // Created as a DRAFT. Before P2 a new paper was published
                    // the instant it was saved and every parent in the class
                    // was notified, so there was no way to prepare one quietly.
                    // Publishing is now a deliberate step in the builder.
                    'publish_state'       => 'draft',
                    'academic_session_id' => AcademicSession::where('school_id', auth()->user()->school_id)
                        ->where('is_current', true)
                        ->value('id'),
                    'created_by'          => auth()->id(),
                ]);

                // Every paper gets a section, so the engine has exactly one
                // shape to reason about.
                $section = $exam->sections()->create([
                    'school_id' => $exam->school_id,
                    'name'      => 'Section 1',
                    'position'  => 1,
                ]);

                // Attach with an explicit order — the player used to depend on
                // insertion order, which was never guaranteed.
                $position = 0;
                foreach ($validated['questions'] as $questionId) {
                    $exam->examQuestions()->create([
                        'school_id'              => $exam->school_id,
                        'online_exam_section_id' => $section->id,
                        'question_bank_id'       => $questionId,
                        'position'               => ++$position,
                    ]);
                }

                QuestionBank::whereIn('id', $validated['questions'])->increment('usage_count');

                // Mirror the form's window and audience into a schedule, which
                // is what eligibility actually reads now. The author can add
                // more schedules for other classes in the builder.
                $schedule = $exam->schedules()->create([
                    'school_id'        => $exam->school_id,
                    'title'            => 'Main schedule',
                    'starts_at'        => $validated['start_time'],
                    'ends_at'          => $validated['end_time'],
                    'duration_minutes' => $validated['duration_minutes'],
                    'is_active'        => true,
                ]);

                $schedule->targets()->create([
                    'school_id'       => $exam->school_id,
                    'school_class_id' => $validated['school_class_id'],
                    'section_id'      => $validated['section_id'],
                ]);

                return $exam;
            });
        } catch (\Throwable $e) {
            Log::error('[OnlineExam] create failed: ' . $e->getMessage());

            return back()->with('error', 'Failed to create exam. ' . $e->getMessage())->withInput();
        }

        // Straight into the builder rather than back to the list: the paper is
        // a draft and the next thing the author wants is to review it and hit
        // publish. Parents are notified on that transition, not on save.
        return redirect()
            ->route('school.online-exam.builder.edit', $exam)
            ->with('success', 'Draft created. Review it below, then publish when you are ready.');
    }

    /**
     * Quick Setup: create an empty draft and drop straight into the builder.
     *
     * The full create form insists on picking questions up front, which is the
     * wrong order when the paper's structure — sections, blueprints, schedules —
     * is the thing you want to lay out first. This scaffolds the shell (one
     * section, one schedule mirroring the window) with no questions, then hands
     * off to the 5-step builder where everything else lives. Nothing is
     * published, so no parent is notified.
     */
    public function quickStore(Request $request)
    {
        Gate::authorize('create', OnlineExam::class);

        $validated = $request->validate([
            'title'            => 'required|string|max:255',
            'type'             => 'required|in:exam,quiz,practice',
            'school_class_id'  => 'required|exists:school_classes,id',
            'section_id'       => 'required|exists:sections,id',
            'subject_id'       => 'required|exists:subjects,id',
            'duration_minutes' => 'required|integer|min:1',
            'start_time'       => 'required|date',
            'end_time'         => 'required|date|after:start_time',
        ]);

        try {
            $exam = DB::transaction(function () use ($validated) {
                $exam = OnlineExam::create($validated + [
                    'total_marks'         => 0,
                    // Legacy NOT-NULL column with no DB default; the paper's real
                    // pass rule is set in the builder's Details step.
                    'passing_marks'       => 0,
                    'publish_state'       => 'draft',
                    'academic_session_id' => AcademicSession::where('school_id', auth()->user()->school_id)
                        ->where('is_current', true)
                        ->value('id'),
                    'created_by'          => auth()->id(),
                ]);

                $exam->sections()->create([
                    'school_id' => $exam->school_id,
                    'name'      => 'Section 1',
                    'position'  => 1,
                ]);

                $schedule = $exam->schedules()->create([
                    'school_id'        => $exam->school_id,
                    'title'            => 'Main schedule',
                    'starts_at'        => $validated['start_time'],
                    'ends_at'          => $validated['end_time'],
                    'duration_minutes' => $validated['duration_minutes'],
                    'is_active'        => true,
                ]);

                $schedule->targets()->create([
                    'school_id'       => $exam->school_id,
                    'school_class_id' => $validated['school_class_id'],
                    'section_id'      => $validated['section_id'],
                ]);

                return $exam;
            });
        } catch (\Throwable $e) {
            Log::error('[OnlineExam] quick create failed: ' . $e->getMessage());

            if ($request->expectsJson()) {
                return response()->json(['message' => 'Could not create the draft. ' . $e->getMessage()], 500);
            }

            return back()->with('error', 'Could not create the draft. ' . $e->getMessage())->withInput();
        }

        $redirect = route('school.online-exam.builder.edit', $exam);

        if ($request->expectsJson()) {
            return response()->json(['message' => 'Draft created — build it below.', 'redirect' => $redirect]);
        }

        return redirect($redirect)->with('success', 'Draft created. Add sections, questions and schedules, then publish.');
    }

    /**
     * Item analysis, distractor spread, the topic × band heatmap and the
     * leaderboard for a paper — the teacher's view of how the cohort did, not
     * just each student in isolation.
     */
    public function analytics(OnlineExam $manage_exam)
    {
        Gate::authorize('viewResults', $manage_exam);

        return view('school.exams.online_exam.analytics', [
            'exam'        => $manage_exam,
            'items'       => $this->analytics->itemAnalysis($manage_exam),
            'heatmap'     => $this->analytics->topicBandHeatmap($manage_exam),
            'leaderboard' => $this->analytics->leaderboard($manage_exam),
        ]);
    }

    /** Stream the paper's results as CSV, in rank order. */
    public function exportResults(OnlineExam $manage_exam): StreamedResponse
    {
        Gate::authorize('viewResults', $manage_exam);

        $rows = $this->analytics->resultsCsvRows($manage_exam);
        $filename = 'results-' . \Illuminate\Support\Str::slug($manage_exam->title) . '-' . now()->format('Ymd') . '.csv';

        return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'w');
            foreach ($rows as $row) {
                fputcsv($out, $row);
            }
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv']);
    }

    /**
     * The manual grading queue for a paper — attempts still waiting on a human
     * for a paragraph or short answer a machine cannot score.
     */
    public function reviewQueue(OnlineExam $manage_exam)
    {
        Gate::authorize('viewResults', $manage_exam);

        return view('school.exams.online_exam.review_queue', [
            'exam'    => $manage_exam,
            'pending' => $this->review->pendingAttempts($manage_exam),
        ]);
    }

    /** One attempt's outstanding subjective answers, with a grading form each. */
    public function reviewAttempt(OnlineExamAttempt $attempt)
    {
        Gate::authorize('viewAttempt', $attempt);

        return view('school.exams.online_exam.review_attempt', [
            'attempt' => $attempt->load('student', 'exam'),
            'pending' => $this->review->pendingAnswers($attempt),
        ]);
    }

    /** Award marks to one subjective answer and finalize the attempt if done. */
    public function awardReview(Request $request, OnlineExamAnswer $answer)
    {
        // The answer carries its own school_id; guard the attempt's exam.
        Gate::authorize('viewAttempt', $answer->attempt);

        $validated = $request->validate([
            'marks'   => 'required|numeric|min:0',
            'comment' => 'nullable|string|max:2000',
        ]);

        $this->review->award(
            $answer,
            (float) $validated['marks'],
            $validated['comment'] ?? null,
            auth()->id()
        );

        return back()->with('success', 'Marks awarded.');
    }

    /**
     * Remove the specified online exam.
     */
    public function destroy(OnlineExam $manage_exam)
    {
        Gate::authorize('delete', $manage_exam);

        if ($manage_exam->attempts()->exists()) {
            return back()->with('error', 'Cannot delete this exam because students have already attempted it. Delete their attempts first or archive the exam instead.');
        }

        DB::transaction(function () use ($manage_exam) {
            QuestionBank::whereIn('id', $manage_exam->examQuestions()->pluck('question_bank_id'))
                ->where('usage_count', '>', 0)
                ->decrement('usage_count');

            $manage_exam->examQuestions()->delete();
            $manage_exam->delete();
        });

        return back()->with('success', 'Exam deleted successfully.');
    }

    /**
     * Fetch questions via AJAX for the create form.
     */
    public function getQuestions(Request $request)
    {
        Gate::authorize('create', OnlineExam::class);

        $request->validate([
            'school_class_id' => 'required|exists:school_classes,id',
            'subject_id'      => 'required|exists:subjects,id',
        ]);

        // QuestionBank hides answer_key / correct_answer / solution_html on
        // serialization, so this no longer ships answer keys into the DOM.
        $questions = QuestionBank::assignable()
            ->where('school_class_id', $request->school_class_id)
            ->where('subject_id', $request->subject_id)
            ->get();

        return response()->json($questions);
    }

    /**
     * Overall results for one exam.
     */
    public function showResults(OnlineExam $manage_exam)
    {
        Gate::authorize('viewResults', $manage_exam);

        $exam = $manage_exam->load('attempts.student');
        $attempts = $exam->attempts;

        // The calibration digest — "these questions behaved nothing like their
        // tag" — is the feedback loop that keeps the bank honest, so it belongs
        // beside the cohort's results, not hidden in the bank.
        $calibrationDigest = $this->calibration->digestForExam($exam);
        $calibrationSummary = $this->calibration->summaryForExam($exam);
        $pendingReviewCount = $this->review->pendingCountForExam($exam);

        return view('school.exams.online_exam.results', compact(
            'exam', 'attempts', 'calibrationDigest', 'calibrationSummary', 'pendingReviewCount'
        ));
    }

    /**
     * Release (or re-hold) results for a `manual`-mode paper.
     *
     * Flips settings.results_released, which OnlineExam::resultsReleased() reads.
     * A merge, not a replace, so the rest of the paper's settings are untouched.
     */
    public function publishResults(Request $request, OnlineExam $manage_exam)
    {
        Gate::authorize('update', $manage_exam);

        $release = $request->boolean('release', true);

        $settings = is_array($manage_exam->settings) ? $manage_exam->settings : [];
        $settings['results_released'] = $release;
        $manage_exam->update(['settings' => $settings]);

        return back()->with('success', $release
            ? 'Results published — students can now see their scores.'
            : 'Results held — students can no longer see their scores.');
    }

    /**
     * One student's answer sheet.
     *
     * Renders the admin's own view. This previously returned the PARENT view
     * (`parent.online_exam.result`) from an admin route, which meant any change
     * to the student-facing result screen silently altered — or broke — the
     * teacher's.
     */
    public function showStudentResult(OnlineExamAttempt $attempt)
    {
        Gate::authorize('viewAttempt', $attempt);

        return view(
            'school.exams.online_exam.attempt',
            $this->results->forAttempt($attempt)
        );
    }

    /**
     * Re-run grading for every attempt on this paper.
     *
     * The payoff for storing per-answer marks: correcting a wrong answer key
     * used to mean every affected student kept their wrong score forever,
     * because the score was only ever derivable at submit time.
     */
    public function regrade(OnlineExam $manage_exam)
    {
        Gate::authorize('regrade', $manage_exam);

        $count = $this->grading->regradeExam($manage_exam);

        // Re-grading is exactly when the evidence changed, so recompute the
        // calibration verdicts off the fresh scores in the same pass.
        $this->calibration->recalibrateExam($manage_exam);

        return back()->with('success', "Re-graded {$count} attempt(s).");
    }

    /**
     * Accept a question's calibration suggestion — re-tag its difficulty to the
     * band its attempt data supports. Advisory and per-question: the teacher is
     * agreeing with the evidence, one click, and the re-tag is audited.
     */
    public function acceptCalibration(OnlineExam $manage_exam, QuestionBank $question)
    {
        Gate::authorize('regrade', $manage_exam);

        abort_unless((int) $question->school_id === (int) $manage_exam->school_id, 404);

        $newBand = $this->calibration->acceptSuggestion($question);

        return back()->with(
            'success',
            $newBand
                ? 'Question re-tagged to its observed difficulty.'
                : 'Nothing to accept — the tag already matches the evidence.'
        );
    }
}
