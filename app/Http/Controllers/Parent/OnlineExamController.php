<?php

namespace App\Http\Controllers\Parent;

use App\Http\Controllers\Controller;
use App\Models\OnlineExam;
use App\Models\OnlineExamAttempt;
use App\Models\Student;
use App\Services\OnlineExam\AdaptivePracticeService;
use App\Services\OnlineExam\AttemptService;
use App\Services\OnlineExam\ExamResultPresenter;
use App\Services\OnlineExam\Support\AttemptNotAllowed;
use App\Services\OnlineExam\WeakTopicPracticeService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Session;

/**
 * The student-facing (parent panel) exam surface.
 *
 * All eligibility, timing, answer handling and grading now live in
 * AttemptService / ExamGradingService — this controller only translates between
 * HTTP and those services. The previous version carried its own copy of each
 * rule, which had drifted from the API's copy.
 */
class OnlineExamController extends Controller
{
    public function __construct(
        private readonly AttemptService $attempts,
        private readonly ExamResultPresenter $results,
        private readonly AdaptivePracticeService $practice,
        private readonly WeakTopicPracticeService $weakTopics,
    ) {
    }

    /**
     * The active child's topic-mastery report — per-topic accuracy and where the
     * adaptive ladder currently stands, weakest topic first. The data that turns
     * a pile of practice attempts into "you are strong here, weak there".
     */
    public function mastery()
    {
        $student = Student::find(Session::get('active_student_id'));

        if (!$student) {
            abort(404, 'No active student selected.');
        }

        return view('parent.online_exam.mastery', [
            'student' => $student,
            'topics'  => $this->practice->topicMastery($student),
        ]);
    }

    /**
     * Build (or resume) an ad-hoc weak-topic practice set and go straight into
     * it. There is nothing to browse to first — the set is generated for this
     * student, this moment.
     *
     * The pool is PracticePoolService's alone: a question committed to a paper
     * the student has not sat yet is never served here, because practice shows
     * the answer.
     */
    public function practise(Request $request): RedirectResponse
    {
        $student = Student::with('currentSession')->find(Session::get('active_student_id'));

        if (!$student || !$student->currentSession) {
            return back()->with('error', 'No active student selected.');
        }

        $request->validate([
            'topic_id'   => 'nullable|integer|exists:question_topics,id',
            'subject_id' => 'nullable|integer|exists:subjects,id',
        ]);

        if ($resume = $this->weakTopics->unfinishedSetFor($student)) {
            return redirect()
                ->route('parent.online-exam.show', $resume)
                ->with('success', 'Picking up where you left off.');
        }

        $topicId = $request->integer('topic_id') ?: null;
        $subjectId = $request->integer('subject_id') ?: null;

        if ($topicId !== null && $subjectId === null) {
            $subjectId = (int) DB::table('question_topics')->where('id', $topicId)->value('subject_id');
        }

        if (!$subjectId) {
            return back()->with('error', 'Choose a topic to practise.');
        }

        $exam = $this->weakTopics->generate(
            $student,
            $subjectId,
            $topicId !== null ? [$topicId] : null
        );

        if (!$exam) {
            return back()->with(
                'error',
                'No practice questions are available for this yet. Check back after your next paper.'
            );
        }

        return redirect()->route('parent.online-exam.show', $exam);
    }

    /**
     * List available and recent exams for the active child.
     */
    public function index()
    {
        $student = Student::with('currentSession')->find(Session::get('active_student_id'));

        if (!$student || !$student->currentSession) {
            return view('parent.online_exam.index', [
                'exams'            => collect(),
                'attempts'         => collect(),
                'used'             => collect(),
                'canRetake'        => collect(),
                'openAttempt'      => null,
                'resumeExam'       => null,
                'modeCounts'       => collect(),
                'overallMastery'   => null,
                'noCurrentSession' => true,
            ]);
        }

        $exams = OnlineExam::published()
            // Ad-hoc weak-topic sets are reached from the practice entry point,
            // not listed here — see the API index for the same exclusion.
            ->catalogue()
            ->where('school_class_id', $student->currentSession->school_class_id)
            ->where('section_id', $student->currentSession->section_id)
            // A practice set has no deadline (AttemptService skips the window
            // for it), so the recency cutoff must not retire one.
            ->where(function ($q) {
                $q->where('end_time', '>', now()->subDays(10))
                    ->orWhere('type', OnlineExam::TYPE_PRACTICE);
            })
            ->latest('start_time')
            ->get();

        $allAttempts = OnlineExamAttempt::where('student_id', $student->id)
            ->whereIn('online_exam_id', $exams->pluck('id'))
            ->orderByDesc('attempt_number')
            ->get();

        $attempts = $allAttempts->keyBy('online_exam_id');
        $used = $allAttempts->countBy('online_exam_id');

        // Whether each paper can be sat again — unlimited on a practice set,
        // which is what makes drilling it the point rather than a dead end.
        $canRetake = $exams->mapWithKeys(function (OnlineExam $exam) use ($used) {
            $max = $this->attempts->maxAttempts($exam);

            return [$exam->id => $max === null || (int) ($used[$exam->id] ?? 0) < $max];
        });

        // An unfinished sitting is the most urgent thing on the page, so it is
        // pulled out of the table and shown as a banner.
        $openAttempt = $allAttempts->first(fn (OnlineExamAttempt $a) => in_array($a->status, [
            OnlineExamAttempt::STATUS_IN_PROGRESS,
            OnlineExamAttempt::STATUS_PAUSED,
        ], true));

        $resumeExam = $openAttempt ? $exams->firstWhere('id', $openAttempt->online_exam_id) : null;

        // Per-mode counts of what the student can actually sit right now — the
        // numbers on the three mode tiles.
        $modeCounts = collect([OnlineExam::TYPE_EXAM, OnlineExam::TYPE_QUIZ, OnlineExam::TYPE_PRACTICE])
            ->mapWithKeys(function (string $type) use ($exams, $attempts, $used) {
                $count = $exams
                    ->where('type', $type)
                    // Same rule the API serves the app — see
                    // AttemptService::isActionable(). Do not re-derive it here.
                    ->filter(fn (OnlineExam $exam) => $this->attempts->isActionable(
                        $exam,
                        $attempts[$exam->id] ?? null,
                        (int) ($used[$exam->id] ?? 0)
                    ))
                    ->count();

                return [$type => $count];
            });

        // The practice payoff, for the progress tile.
        $mastery = $this->practice->topicMastery($student);
        $seen = (int) $mastery->sum('seen');
        $overallMastery = $seen > 0 ? round($mastery->sum('correct') / $seen * 100) : null;

        return view('parent.online_exam.index', compact(
            'exams', 'attempts', 'used', 'canRetake',
            'openAttempt', 'resumeExam', 'modeCounts', 'overallMastery'
        ));
    }

    /**
     * Open (or resume) the exam player.
     */
    public function show(OnlineExam $exam)
    {
        $student = Student::with('currentSession')->find(Session::get('active_student_id'));

        if (!$student) {
            abort(404, 'No active student selected.');
        }

        try {
            $attempt = $this->attempts->startOrResume($exam, $student, 'web');
        } catch (AttemptNotAllowed $e) {
            abort($e->status === 409 ? 403 : $e->status, $e->getMessage());
        }

        // A finished attempt comes back when the paper allows no more sittings.
        if ($attempt->isFinished()) {
            return redirect()->route('parent.online-exam.result', $attempt);
        }

        // A sitting whose clock ran out while the student was away is closed
        // here, not served as a paper with zero seconds left. The 30s floor
        // keeps a freshly created attempt safe on a paper with no duration set.
        if (!$exam->isPractice()
            && $this->attempts->remainingSeconds($attempt) <= 0
            && $attempt->attempt_started_at->isBefore(now()->subSeconds(30))
        ) {
            $attempt = $this->attempts->autoSubmit($attempt);

            return redirect()
                ->route('parent.online-exam.result', $attempt)
                ->with('status', 'Time was up, so your saved answers were submitted automatically.');
        }

        $questions = $this->attempts->questionsFor($attempt);
        $remainingSeconds = $this->attempts->remainingSeconds($attempt);
        $savedAnswers = $attempt->answers()->pluck('response', 'question_bank_id');

        return view('parent.online_exam.show', compact(
            'exam', 'questions', 'attempt', 'remainingSeconds', 'savedAnswers'
        ));
    }

    /**
     * Autosave a single answer.
     *
     * This route did not exist before: `saveAnswer` was implemented only on the
     * mobile API, so a web student who refreshed, lost connection or ran out of
     * battery lost every answer — and submit() opened by deleting whatever was
     * stored. This is the fix for that.
     */
    public function saveAnswer(Request $request, OnlineExam $exam)
    {
        $validated = $request->validate([
            'question_bank_id'     => ['required', 'integer'],
            'answer'               => ['nullable'],
            'is_marked_for_review' => ['nullable', 'boolean'],
        ]);

        $attempt = $this->openAttemptFor($exam);

        if (!$attempt) {
            return response()->json(['message' => 'No active attempt found.'], 404);
        }

        try {
            $answer = $this->attempts->saveAnswer(
                $attempt,
                (int) $validated['question_bank_id'],
                $validated['answer'] ?? null,
                (bool) ($validated['is_marked_for_review'] ?? false)
            );
        } catch (AttemptNotAllowed $e) {
            return response()->json(['message' => $e->getMessage(), 'reason' => $e->reason], $e->status);
        }

        $payload = [
            'message'           => 'Answer saved.',
            'remaining_seconds' => $this->attempts->remainingSeconds($attempt),
        ];

        // Practice mode grades as you go — hand the player the verdict so it can
        // show correct/incorrect and the solution immediately.
        if ($exam->isPractice()) {
            $payload['feedback'] = $this->attempts->practiceFeedback($attempt, $answer);
        }

        return response()->json($payload);
    }

    /**
     * Final submit.
     */
    public function store(Request $request, OnlineExam $exam)
    {
        $attempt = $this->openAttemptFor($exam);

        if (!$attempt) {
            return redirect()->route('parent.online-exam.index')
                ->with('error', 'No active attempt was found for this exam.');
        }

        try {
            // A late submit closes the attempt as a timeout instead of being
            // refused — the answers were autosaved, and leaving the sitting
            // open forever helps nobody.
            $attempt = $this->attempts->submitOrTimeout(
                $attempt,
                $request->input('answers', []),
                'web'
            );
        } catch (AttemptNotAllowed $e) {
            if ($e->reason === 'already_submitted') {
                $resultUrl = route('parent.online-exam.result', $attempt);

                return $request->expectsJson()
                    ? response()->json(['redirect' => $resultUrl])
                    : redirect($resultUrl);
            }

            $indexUrl = route('parent.online-exam.index');

            return $request->expectsJson()
                ? response()->json(['redirect' => $indexUrl, 'message' => $e->getMessage()], 422)
                : redirect($indexUrl)->with('error', $e->getMessage());
        }

        // The player submits over AJAX (nested answer shapes can't ride a form
        // field), so hand it a redirect target rather than a 302 it can't follow.
        $resultUrl = route('parent.online-exam.result', $attempt);

        if ($request->expectsJson()) {
            return response()->json(['redirect' => $resultUrl]);
        }

        return redirect($resultUrl)->with('success', 'Exam submitted successfully!');
    }

    /**
     * The result screen for one attempt.
     */
    public function result(OnlineExamAttempt $attempt)
    {
        if ((int) $attempt->student_id !== (int) Session::get('active_student_id')) {
            abort(403);
        }

        // Result-release policy: a paper set to after_close / scheduled / manual
        // holds the score until its moment. Default (immediate) never gates.
        $exam = $attempt->exam;
        if (!$exam->resultsReleased()) {
            return redirect()
                ->route('parent.online-exam.index')
                ->with('info', $this->resultHeldMessage($exam));
        }

        return view('parent.online_exam.result', $this->results->forAttempt($attempt));
    }

    /** Plain-English "when will I see my result" line for a held paper. */
    private function resultHeldMessage(OnlineExam $exam): string
    {
        return match ($exam->examSettings()->showResultMode()) {
            'scheduled' => 'Your exam was submitted. Results will be available on '
                . optional($exam->examSettings()->resultReleaseAt())->format('d M Y, g:i A') . '.',
            'after_close' => 'Your exam was submitted. Results will be available once the exam window closes.',
            'manual'      => 'Your exam was submitted. Results will be published by your teacher.',
            default       => 'Your exam was submitted. Results are not available yet.',
        };
    }

    /** The student's open attempt on this exam, if any. */
    private function openAttemptFor(OnlineExam $exam): ?OnlineExamAttempt
    {
        return OnlineExamAttempt::where('online_exam_id', $exam->id)
            ->where('student_id', Session::get('active_student_id'))
            ->whereIn('status', [
                OnlineExamAttempt::STATUS_IN_PROGRESS,
                OnlineExamAttempt::STATUS_PAUSED,
            ])
            ->orderByDesc('attempt_number')
            ->first();
    }
}
