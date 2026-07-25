<?php

namespace App\Http\Controllers\Api\V1\Parent;

use App\Http\Controllers\Controller;
use App\Models\OnlineExam;
use App\Models\OnlineExamAttempt;
use App\Models\Student;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class OnlineExamController extends Controller
{
    public function index(Request $request)
    {
        $request->validate(['student_id' => 'required|exists:students,id']);
        $student = Student::with('currentSession')->findOrFail($request->student_id);

        // D3: Null safety — return empty if no current session
        if (!$student->currentSession) {
            return response()->json(['data' => []]);
        }

        $exams = OnlineExam::where('school_class_id', $student->currentSession->school_class_id)
            ->where('section_id', $student->currentSession->section_id)
            ->where('end_time', '>', now()->subDays(30))
            ->with('subject')
            ->latest('start_time')
            ->get();

        $attempts = OnlineExamAttempt::where('student_id', $student->id)
            ->whereIn('online_exam_id', $exams->pluck('id'))
            ->get()->keyBy('online_exam_id');

        $formattedExams = $exams->map(function ($exam) use ($attempts) {
            $attempt = $attempts->get($exam->id);
            return [
                'id' => $exam->id,
                'title' => $exam->title,
                'subject_name' => $exam->subject->name,
                'start_time' => $exam->start_time->toDateTimeString(),
                'end_time' => $exam->end_time->toDateTimeString(),
                'duration_minutes' => $exam->duration_minutes,
                'status' => $exam->status,
                'attempt_status' => $attempt ? $attempt->status : null,
                'attempt_id' => $attempt ? $attempt->id : null,
            ];
        });

        return response()->json(['data' => $formattedExams]);
    }

    public function startOrShowExam(Request $request, OnlineExam $exam)
    {
        $request->validate(['student_id' => 'required|exists:students,id']);
        $student = Student::with('currentSession')->findOrFail($request->student_id);

        // D4: Null safety — return error if no current session
        if (!$student->currentSession) {
            return response()->json(['message' => 'Student is not enrolled in the current academic session.'], 404);
        }

        if ($exam->section_id != $student->currentSession->section_id) {
            return response()->json(['message' => 'This exam is not for your section.'], 403);
        }
        if (now()->isBefore($exam->start_time)) {
            return response()->json(['message' => 'This exam has not started yet.'], 403);
        }
        if (now()->isAfter($exam->end_time)) {
            return response()->json(['message' => 'This exam has already ended.'], 403);
        }

        $attempt = OnlineExamAttempt::firstOrCreate(
            ['online_exam_id' => $exam->id, 'student_id' => $student->id],
            ['attempt_started_at' => now(), 'school_id' => $student->school_id]
        );

        if ($attempt->status == 'completed') {
            return response()->json(['action' => 'redirect_to_result', 'attempt_id' => $attempt->id]);
        }

        // Fetch previously saved answers for this attempt
        $savedAnswers = $attempt->answers()->pluck('submitted_answer', 'question_bank_id');

        // Ensure empty collection is an empty object {} instead of [] in JSON
        if ($savedAnswers->isEmpty()) {
            $savedAnswers = (object)[];
        }

        // Timer calculation using attempt start time + duration
        $endTime = $attempt->attempt_started_at->copy()->addMinutes($exam->duration_minutes);
        $remainingSeconds = Carbon::now()->diffInSeconds($endTime, false);
        if ($remainingSeconds < 0) $remainingSeconds = 0;

        // Map questions for the student
        $questions = $exam->questions()->get()->map(function ($q) {
            return [
                'id' => $q->id,
                'question' => $q->question,
                'options' => $q->options,
                'marks' => $q->marks,
            ];
        });

        return response()->json([
            'action' => 'start_exam',
            'exam' => [
                'id' => $exam->id,
                'title' => $exam->title,
            ],
            'attempt' => [
                'id' => $attempt->id,
                'remaining_seconds' => $remainingSeconds,
                'saved_answers' => $savedAnswers,
            ],
            'questions' => $questions
        ]);
    }

    public function submitExam(Request $request, OnlineExam $exam)
    {
        $request->validate([
            'student_id' => 'required|exists:students,id',
            'answers' => 'present|array',
        ]);
        $studentId = $request->student_id;
        $student = Student::with('currentSession')->findOrFail($studentId);

        if (!$student->currentSession) {
            return response()->json(['message' => 'Student is not enrolled in the current academic session.'], 404);
        }

        if ($exam->section_id != $student->currentSession->section_id) {
            return response()->json(['message' => 'This exam is not for your section.'], 403);
        }

        $attempt = OnlineExamAttempt::firstOrCreate(
            ['online_exam_id' => $exam->id, 'student_id' => $studentId],
            ['attempt_started_at' => now(), 'school_id' => $student->school_id]
        );

        if ($attempt->status == 'completed') {
            return response()->json([
                'message' => 'You have already submitted this exam.',
                'action' => 'redirect_to_result',
                'attempt_id' => $attempt->id,
            ], 409);
        }

        $submittedAnswers = $request->input('answers', []);
        $questions = $exam->questions()->get()->keyBy('id');
        $score = 0;

        try {
            DB::beginTransaction();
            $attempt->answers()->delete(); // Clear previous answers before saving final ones

            foreach ($questions as $question) {
                $submittedAnswerKey = $submittedAnswers[(string)$question->id] ?? null;
                $isCorrect = ($submittedAnswerKey !== null && $submittedAnswerKey == $question->correct_answer);

                if ($isCorrect) {
                    $score += $question->marks;
                }

                // D2: school_id is auto-set by BelongsToSchool trait boot method
                $attempt->answers()->create([
                    'question_bank_id' => $question->id,
                    'submitted_answer' => $submittedAnswerKey,
                    'is_correct' => $isCorrect,
                ]);
            }

            $attempt->update([
                'score' => $score,
                'status' => 'completed',
                'attempt_ended_at' => now(),
            ]);

            DB::commit();
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error("API Exam Submission Failed for Attempt ID {$attempt->id}: " . $e->getMessage());
            return response()->json(['message' => 'A server error occurred during submission. Please try again.'], 500);
        }

        return response()->json([
            'message' => 'Exam submitted successfully!',
            'attempt_id' => $attempt->id,
        ]);
    }

    /**
     * Show the detailed result of a completed attempt.
     */
    public function showResult(Request $request, OnlineExamAttempt $attempt)
    {
        $request->validate(['student_id' => 'required|exists:students,id']);

        // Security: verify the student owns this attempt
        if ($attempt->student_id != $request->student_id) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $attempt->load('exam.questions', 'answers.question');

        // Calculate rank
        $allAttempts = OnlineExamAttempt::where('online_exam_id', $attempt->online_exam_id)
            ->where('status', 'completed')->whereNotNull('attempt_ended_at')->get()
            ->map(fn($a) => tap($a, fn($a) => $a->time_taken_seconds = $a->attempt_ended_at->diffInSeconds($a->attempt_started_at)))
            ->sortByDesc('score')->sortBy('time_taken_seconds')->values();

        $rank = $allAttempts->search(fn($a) => $a->id == $attempt->id);
        $rank = ($rank === false) ? 0 : $rank + 1;
        $totalRankedStudents = $allAttempts->count();

        // Calculate statistics
        $totalQuestions = $attempt->exam->questions->count();
        $answers = $attempt->answers->keyBy('question_bank_id');
        $correctCount = 0;
        $incorrectCount = 0;

        $questionAnalysis = $attempt->exam->questions->map(function ($question) use ($answers, &$correctCount, &$incorrectCount) {
            $answer = $answers->get($question->id);
            $status = 'unanswered';
            if ($answer && $answer->submitted_answer !== null) {
                if ($answer->is_correct) {
                    $status = 'correct';
                    $correctCount++;
                } else {
                    $status = 'incorrect';
                    $incorrectCount++;
                }
            }
            return [
                'question_id' => $question->id,
                'question_text' => $question->question,
                'options' => $question->options,
                'correct_answer_key' => $question->correct_answer,
                'submitted_answer_key' => $answer->submitted_answer ?? null,
                'status' => $status,
            ];
        });

        $attemptedCount = $correctCount + $incorrectCount;
        $unansweredCount = $totalQuestions - $attemptedCount;
        $accuracy = ($attemptedCount > 0) ? round(($correctCount / $attemptedCount) * 100, 2) : 0;

        $timeTakenSeconds = $attempt->attempt_ended_at
            ? $attempt->attempt_ended_at->diffInSeconds($attempt->attempt_started_at)
            : 0;

        return response()->json([
            'exam_title' => $attempt->exam->title,
            'score' => $attempt->score,
            'total_marks' => $attempt->exam->total_marks,
            'passing_marks' => $attempt->exam->passing_marks,
            'status' => $attempt->score >= $attempt->exam->passing_marks ? 'Pass' : 'Fail',
            'rank' => $rank,
            'total_ranked_students' => $totalRankedStudents,
            'accuracy' => $accuracy,
            'total_questions' => $totalQuestions,
            'attempted_count' => $attemptedCount,
            'correct_count' => $correctCount,
            'incorrect_count' => $incorrectCount,
            'unanswered_count' => $unansweredCount,
            'time_taken_seconds' => $timeTakenSeconds,
            'question_analysis' => $questionAnalysis,
        ]);
    }

    /**
     * D1: Save a single answer during an exam with proper security checks.
     */
    public function saveAnswer(Request $request)
    {
        $validated = $request->validate([
            'student_id'       => 'required|exists:students,id',
            'online_exam_id'   => 'required|exists:online_exams,id',
            'question_bank_id' => 'required|exists:question_banks,id',
            'answer_key'       => 'nullable|string',
        ]);

        // Find the student's current attempt for this exam
        $attempt = OnlineExamAttempt::where('online_exam_id', $validated['online_exam_id'])
            ->where('student_id', $validated['student_id'])
            ->first();

        if (!$attempt) {
            return response()->json(['message' => 'No active exam attempt found. Please start the exam first.'], 404);
        }

        // D1: Block saving if the attempt is already completed
        if ($attempt->status === 'completed') {
            return response()->json(['message' => 'This exam has already been submitted. Answers cannot be changed.'], 409);
        }

        // D1: Block saving if the exam window has closed
        $exam = OnlineExam::find($validated['online_exam_id']);
        if ($exam && now()->isAfter($exam->end_time)) {
            return response()->json(['message' => 'The exam window has closed.'], 403);
        }

        // Save or update the answer for this question
        $attempt->answers()->updateOrCreate(
            ['question_bank_id' => $validated['question_bank_id']],
            ['submitted_answer' => $validated['answer_key']]
        );

        return response()->json(['message' => 'Answer saved.']);
    }
}