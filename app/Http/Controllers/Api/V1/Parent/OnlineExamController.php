<?php

namespace App\Http\Controllers\Api\V1\Parent;

use App\Http\Controllers\Controller;
use App\Models\OnlineExam;
use App\Models\OnlineExamAttempt;
use App\Traits\AuthorizesParentStudent;
use App\Services\OnlineExam\AdaptivePracticeService;
use App\Services\OnlineExam\AttemptService;
use App\Services\OnlineExam\ExamResultPresenter;
use App\Services\OnlineExam\Support\AttemptNotAllowed;
use App\Services\OnlineExam\WeakTopicPracticeService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Mobile app surface for online exams.
 *
 * Shares AttemptService / ExamGradingService / ExamResultPresenter with the web
 * controller, so the two can no longer disagree about eligibility, timing or
 * scoring — which they did: this controller used to skip the exam-window check
 * on submit entirely.
 *
 * Response shape is unchanged for the shipped app build. New fields are
 * additive; `questions[].options` is still emitted as the legacy key/value map
 * alongside the new structured `choices`, so older installs keep working until
 * P5 ships the new renderers.
 */
class OnlineExamController extends Controller
{
    use AuthorizesParentStudent;

    public function __construct(
        private readonly AttemptService $attempts,
        private readonly ExamResultPresenter $results,
        private readonly AdaptivePracticeService $practice,
        private readonly WeakTopicPracticeService $weakTopics,
    ) {
    }

    /**
     * The student's topic-mastery report — the payoff surface for practice.
     *
     * Practice writes to the ladder on every answer, but until this existed the
     * app had nowhere to show what that produced, which made a practice set
     * look like a quiz you happen to be allowed to retake. Weakest topic first,
     * because that is the one the student should practise next.
     */
    public function mastery(Request $request)
    {
        $request->validate(['student_id' => 'required|exists:students,id']);
        $student = $this->authorizeStudent($request);

        $topics = $this->practice->topicMastery($student)->values();

        $seen = (int) $topics->sum('seen');
        $correct = (int) $topics->sum('correct');

        return response()->json([
            'data' => $topics,
            'summary' => [
                'topics_practised' => $topics->count(),
                'questions_seen'   => $seen,
                'correct'          => $correct,
                'overall_mastery'  => $seen > 0 ? round($correct / $seen * 100, 1) : 0.0,
                // topicMastery() sorts weakest first, so the head of the list is
                // the recommendation.
                'weakest_topic'    => $topics->first()['topic'] ?? null,
            ],
        ]);
    }

    /**
     * Turn the mastery report's "practise next: X" into something sittable.
     *
     * Takes either a topic (practise this one) or a subject (practise whatever
     * is weakest in it); a topic implies its subject, because an ad-hoc set is
     * single-subject — `online_exams.subject_id` is NOT NULL.
     *
     * An unfinished set is handed back rather than a new one, so tapping the
     * button twice does not leave a trail of half-answered papers.
     *
     * The question pool comes from PracticePoolService and nowhere else: a
     * question sitting on a paper this student has not sat yet must never be
     * served here, because practice reveals the answer.
     */
    public function practise(Request $request)
    {
        $request->validate([
            'student_id' => 'required|exists:students,id',
            'topic_id'   => 'nullable|integer|exists:question_topics,id',
            'subject_id' => 'nullable|integer|exists:subjects,id',
            'size'       => 'nullable|integer|min:1|max:30',
        ]);

        $student = $this->authorizeStudent($request, ['currentSession']);

        if (!$student->currentSession) {
            return response()->json(['message' => 'This student has no current enrolment.'], 422);
        }

        if ($resume = $this->weakTopics->unfinishedSetFor($student)) {
            return response()->json([
                'data' => [
                    'online_exam_id' => $resume->id,
                    'resumed'        => true,
                    'question_count' => $resume->examQuestions()->count(),
                ],
                'message' => 'Picking up where you left off.',
            ]);
        }

        $topicId = $request->integer('topic_id') ?: null;
        $subjectId = $request->integer('subject_id') ?: null;

        if ($topicId !== null && $subjectId === null) {
            $subjectId = (int) DB::table('question_topics')->where('id', $topicId)->value('subject_id');
        }

        if (!$subjectId) {
            return response()->json([
                'message' => 'Choose a subject or a topic to practise.',
            ], 422);
        }

        $exam = $this->weakTopics->generate(
            $student,
            $subjectId,
            $topicId !== null ? [$topicId] : null,
            $request->integer('size') ?: WeakTopicPracticeService::DEFAULT_SIZE
        );

        if (!$exam) {
            // Genuinely nothing to serve — every candidate is either withheld
            // until a paper closes or locked by a teacher. Say so; do not open
            // an empty paper.
            return response()->json([
                'message' => 'No practice questions are available for this yet. Check back after your next paper.',
            ], 404);
        }

        return response()->json([
            'data' => [
                'online_exam_id' => $exam->id,
                'resumed'        => false,
                'question_count' => $exam->examQuestions()->count(),
            ],
            'message' => 'Your practice set is ready.',
        ], 201);
    }

    public function index(Request $request)
    {
        $request->validate(['student_id' => 'required|exists:students,id']);
        $student = $this->authorizeStudent($request, ['currentSession']);

        if (!$student->currentSession) {
            return response()->json(['data' => []]);
        }

        $exams = OnlineExam::published()
            // Ad-hoc "practise my weak topics" sets are scratch papers: the
            // student reaches the current one from the practice entry point, and
            // listing every set they have ever generated would bury the papers
            // their teacher actually set.
            ->catalogue()
            ->where('school_class_id', $student->currentSession->school_class_id)
            ->where('section_id', $student->currentSession->section_id)
            // Practice sets deliberately have no deadline (AttemptService skips
            // the window for them), so the 30-day recency cutoff must not hide
            // one — that would retire a revision set nobody asked to retire.
            ->where(function ($q) {
                $q->where('end_time', '>', now()->subDays(30))
                    ->orWhere('type', OnlineExam::TYPE_PRACTICE);
            })
            ->with('subject')
            ->latest('start_time')
            ->get();

        $attempts = OnlineExamAttempt::where('student_id', $student->id)
            ->whereIn('online_exam_id', $exams->pluck('id'))
            ->orderByDesc('attempt_number')
            ->get();

        $latest = $attempts->keyBy('online_exam_id');
        $used = $attempts->countBy('online_exam_id');

        $data = $exams->map(function (OnlineExam $exam) use ($latest, $used) {
            $attempt = $latest->get($exam->id);
            $attemptsUsed = (int) ($used[$exam->id] ?? 0);
            // Schedule-level overrides need the student's schedule, which this
            // list does not resolve; the paper's own limit is what the card
            // needs to decide whether to offer another go.
            $maxAttempts = $this->attempts->maxAttempts($exam);
            $settings = $exam->examSettings();

            return [
                'id'               => $exam->id,
                'title'            => $exam->title,
                'subject_name'     => $exam->subject->name ?? null,
                'type'             => $exam->type ?? 'exam',
                'start_time'       => $exam->start_time?->toDateTimeString(),
                'end_time'         => $exam->end_time?->toDateTimeString(),
                'duration_minutes' => $exam->duration_minutes,
                'status'           => $exam->windowState(),
                'attempt_status'   => $attempt?->status,
                'attempt_id'       => $attempt?->id,
                // Last sitting's headline numbers, so the hub can show a
                // "recent" strip without a call per exam.
                'last_percentage'   => $attempt?->percentage,
                'last_score'        => $attempt?->score,
                'last_max_score'    => $attempt?->max_score,
                'last_submitted_at' => $attempt?->attempt_ended_at?->toDateTimeString(),
                // Delivery-mode metadata, so the app can tell a one-shot exam
                // from a set the student is meant to drill repeatedly.
                'attempts_used'    => $attemptsUsed,
                'max_attempts'     => $maxAttempts, // null = unlimited
                'can_reattempt'    => $maxAttempts === null || $attemptsUsed < $maxAttempts,
                // The single source of truth for every "N to take" count, so
                // the app and the web portal cannot disagree about it.
                'is_actionable'    => $this->attempts->isActionable($exam, $attempt, $attemptsUsed, $maxAttempts),
                'is_timed'         => !$exam->isPractice(),
                'instant_feedback' => $exam->isPractice() && $settings->practiceInstantFeedback(),
            ];
        });

        return response()->json(['data' => $data]);
    }

    public function startOrShowExam(Request $request, OnlineExam $exam)
    {
        $request->validate(['student_id' => 'required|exists:students,id']);
        $student = $this->authorizeStudent($request, ['currentSession']);

        try {
            $attempt = $this->attempts->startOrResume($exam, $student, 'app');
        } catch (AttemptNotAllowed $e) {
            return response()->json(['message' => $e->getMessage(), 'reason' => $e->reason], $e->status);
        }

        if ($attempt->isFinished()) {
            return response()->json([
                'action'     => 'redirect_to_result',
                'attempt_id' => $attempt->id,
            ]);
        }

        // An older sitting whose clock ran out while the app was away: close it
        // here rather than serving a paper with zero seconds on it. The 30s
        // floor keeps a freshly created attempt safe on a paper misconfigured
        // with no duration.
        if (!$exam->isPractice()
            && $this->attempts->remainingSeconds($attempt) <= 0
            && $attempt->attempt_started_at->isBefore(now()->subSeconds(30))
        ) {
            $attempt = $this->attempts->autoSubmit($attempt);

            return response()->json([
                'action'         => 'redirect_to_result',
                'attempt_id'     => $attempt->id,
                'auto_submitted' => true,
                'message'        => 'Time was up, so your saved answers were submitted automatically.',
            ]);
        }

        // Legacy key/value map of saved answers, for the shipped app build.
        $savedAnswers = $attempt->answers()
            ->pluck('submitted_answer', 'question_bank_id')
            ->filter(fn ($v) => $v !== null);

        $savedResponses = $attempt->answers()
            ->pluck('response', 'question_bank_id')
            ->filter(fn ($v) => $v !== null);

        return response()->json([
            'action' => 'start_exam',
            'exam'   => [
                'id'    => $exam->id,
                'title' => $exam->title,
                'type'  => $exam->type ?? 'exam',
                // Practice is untimed, so `remaining_seconds` is 0 by design —
                // the player must read this flag rather than treat 0 as "time
                // is up" and auto-submit the moment the set opens.
                'is_timed'         => !$exam->isPractice(),
                'instant_feedback' => $exam->isPractice() && $exam->examSettings()->practiceInstantFeedback(),
            ],
            'attempt' => [
                'id'                => $attempt->id,
                'attempt_number'    => $attempt->attempt_number,
                'remaining_seconds' => $this->attempts->remainingSeconds($attempt),
                'saved_answers'     => $savedAnswers->isEmpty() ? (object) [] : $savedAnswers,
                'saved_responses'   => $savedResponses->isEmpty() ? (object) [] : $savedResponses,
            ],
            'questions' => $this->attempts->questionsFor($attempt),
        ]);
    }

    public function submitExam(Request $request, OnlineExam $exam)
    {
        $request->validate([
            'student_id' => 'required|exists:students,id',
            'answers'    => 'present|array',
        ]);

        // Guarded: this used the request's student_id directly, so a parent could
        // submit an exam on behalf of another family's child.
        $student = $this->authorizeStudent($request);

        $attempt = $this->openAttempt($exam, $student->id);

        if (!$attempt) {
            // No open attempt: either already submitted, or never started.
            $finished = $this->latestAttempt($exam, $student->id);

            if ($finished) {
                return response()->json([
                    'message'    => 'You have already submitted this exam.',
                    'action'     => 'redirect_to_result',
                    'attempt_id' => $finished->id,
                ], 409);
            }

            return response()->json(['message' => 'No active exam attempt found.'], 404);
        }

        try {
            $attempt = $this->attempts->submitOrTimeout($attempt, $request->input('answers', []), 'app');
        } catch (AttemptNotAllowed $e) {
            return response()->json([
                'message'    => $e->getMessage(),
                'reason'     => $e->reason,
                'attempt_id' => $attempt->id,
            ], $e->status);
        }

        // A submit that arrived after the clock ran out is closed as a timeout
        // rather than refused, so the app can land on the result instead of a
        // dialog the student can do nothing about.
        $timedOut = $attempt->submit_reason === 'timeout';

        return response()->json([
            'message' => $timedOut
                ? 'Time was up, so your saved answers were submitted automatically.'
                : 'Exam submitted successfully!',
            'attempt_id'     => $attempt->id,
            'auto_submitted' => $timedOut,
        ]);
    }

    public function showResult(Request $request, OnlineExamAttempt $attempt)
    {
        $request->validate(['student_id' => 'required|exists:students,id']);

        // The old check compared the attempt against the *claimed* student_id, which
        // any caller controls — so supplying another child's id together with their
        // attempt id passed. Authorise the child first, then match the attempt to it.
        $student = $this->authorizeStudent($request);

        if ((int) $attempt->student_id !== $student->id) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        // Result-release policy. Default (immediate) never gates, so existing
        // papers are unaffected; a held paper returns a clean flag instead of the
        // score, rather than the app inventing one.
        $exam = $attempt->exam;
        if (!$exam->resultsReleased()) {
            return response()->json([
                'released'   => false,
                'result_mode' => $exam->examSettings()->showResultMode(),
                'release_at' => optional($exam->examSettings()->resultReleaseAt())->toIso8601String(),
                'message'    => 'Results for this exam have not been released yet.',
            ]);
        }

        return response()->json(['released' => true] + $this->results->toArray($attempt));
    }

    /**
     * Autosave one answer.
     */
    public function saveAnswer(Request $request)
    {
        $validated = $request->validate([
            'student_id'           => 'required|exists:students,id',
            'online_exam_id'       => 'required|exists:online_exams,id',
            'question_bank_id'     => 'required|integer',
            'answer_key'           => 'nullable',
            'answer'               => 'nullable',
            'is_marked_for_review' => 'nullable|boolean',
        ]);

        // Guarded: autosave previously trusted the request's student_id, so answers
        // could be written into another student's attempt.
        $student = $this->authorizeStudent($request);

        $exam = OnlineExam::findOrFail($validated['online_exam_id']);
        $attempt = $this->openAttempt($exam, $student->id);

        if (!$attempt) {
            return response()->json([
                'message' => 'No active exam attempt found. Please start the exam first.',
            ], 404);
        }

        try {
            $answer = $this->attempts->saveAnswer(
                $attempt,
                (int) $validated['question_bank_id'],
                // `answer_key` is the legacy field name the shipped app sends.
                $validated['answer'] ?? $validated['answer_key'] ?? null,
                (bool) ($validated['is_marked_for_review'] ?? false)
            );
        } catch (AttemptNotAllowed $e) {
            return response()->json(['message' => $e->getMessage(), 'reason' => $e->reason], $e->status);
        }

        $payload = [
            'message'           => 'Answer saved.',
            'remaining_seconds' => $this->attempts->remainingSeconds($attempt),
        ];

        // Practice sets grade as you go, so the app can show instant feedback.
        // Legacy keys kept for the shipped build; `feedback` matches the web and
        // carries the per-type review (correct answer + solution).
        if ($exam->isPractice()) {
            $payload['is_correct'] = $answer->is_correct;
            $payload['marks_awarded'] = $answer->marks_awarded;
            $payload['feedback'] = $this->attempts->practiceFeedback($attempt, $answer);
        }

        return response()->json($payload);
    }

    private function openAttempt(OnlineExam $exam, int $studentId): ?OnlineExamAttempt
    {
        return OnlineExamAttempt::where('online_exam_id', $exam->id)
            ->where('student_id', $studentId)
            ->whereIn('status', [
                OnlineExamAttempt::STATUS_IN_PROGRESS,
                OnlineExamAttempt::STATUS_PAUSED,
            ])
            ->orderByDesc('attempt_number')
            ->first();
    }

    private function latestAttempt(OnlineExam $exam, int $studentId): ?OnlineExamAttempt
    {
        return OnlineExamAttempt::where('online_exam_id', $exam->id)
            ->where('student_id', $studentId)
            ->orderByDesc('attempt_number')
            ->first();
    }
}
