<?php

namespace App\Http\Controllers\Parent;

use App\Http\Controllers\Controller;
use App\Models\OnlineExam;
use App\Models\OnlineExamAttempt;
use App\Models\Student;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log; // Import Log facade
use Illuminate\Support\Facades\Session;

class OnlineExamController extends Controller
{
    /**
     * List all available and completed exams for the student.
     */
    public function index()
    {
        $student = Student::with('currentSession')->find(Session::get('active_student_id'));

        // Guard: If the student is not enrolled in the current academic session
        if (!$student || !$student->currentSession) {
            return view('parent.online_exam.index', [
                'exams' => collect(),
                'attempts' => collect(),
                'noCurrentSession' => true,
            ]);
        }

        $exams = OnlineExam::where('school_class_id', $student->currentSession->school_class_id)
            ->where('section_id', $student->currentSession->section_id)
            ->where('end_time', '>', now()->subDays(10))
            ->latest('start_time')
            ->get();
            
        $attempts = OnlineExamAttempt::where('student_id', $student->id)
            ->whereIn('online_exam_id', $exams->pluck('id'))
            ->get()->keyBy('online_exam_id');

        return view('parent.online_exam.index', compact('exams', 'attempts'));
    }

    /**
     * Show the exam interface to the student with persistent state.
     */
    public function show(OnlineExam $exam)
    {
        $student = Student::with('currentSession')->find(Session::get('active_student_id'));

        if (!$student || !$student->currentSession) {
            abort(404, 'Student not enrolled in the current academic session.');
        }

        if ($exam->section_id != $student->currentSession->section_id) abort(403, 'This exam is not for your section.');
        if (now()->isBefore($exam->start_time)) abort(403, 'This exam has not started yet.');
        if (now()->isAfter($exam->end_time)) abort(403, 'This exam has already ended.');

        $attempt = OnlineExamAttempt::firstOrCreate(
            ['online_exam_id' => $exam->id, 'student_id' => $student->id],
            ['attempt_started_at' => now(), 'school_id' => $student->school_id]
        );

        if ($attempt->status == 'completed') {
            return redirect()->route('parent.online-exam.result', $attempt);
        }
        
        $totalDurationInSeconds = $exam->duration_minutes * 60;
        $elapsedSeconds = time() - $attempt->attempt_started_at->timestamp;
        $remainingSeconds = $totalDurationInSeconds - $elapsedSeconds;

        if ($remainingSeconds < 0) $remainingSeconds = 0;

        $questions = $exam->questions()->get();

        return view('parent.online_exam.show', compact('exam', 'questions', 'attempt', 'remainingSeconds'));
    }

    /**
     * Store and grade the student's submission with time validation.
     */
    public function store(Request $request, OnlineExam $exam)
    {
        $studentId = Session::get('active_student_id');
        $attempt = OnlineExamAttempt::where('online_exam_id', $exam->id)
            ->where('student_id', $studentId)
            ->where('status', 'in-progress')
            ->firstOrFail();

        $timeLimit = $attempt->attempt_started_at->addMinutes($exam->duration_minutes)->addSeconds(15); // 15s grace
        if (Carbon::now()->isAfter($timeLimit)) {
            return redirect()->route('parent.online-exam.index')->with('error', 'Submission failed. The exam time is over.');
        }

        $submittedAnswers = $request->input('answers', []);
        $questions = $exam->questions()->get()->keyBy('id');
        $score = 0;
        
        try {
            DB::beginTransaction();
            $attempt->answers()->delete();

            foreach ($questions as $question) {
                $submittedAnswer = $submittedAnswers[$question->id] ?? null;
                $isCorrect = ($submittedAnswer !== null && $submittedAnswer == $question->correct_answer);

                if ($isCorrect) $score += $question->marks;

                // This create call will now work because the relationship exists
                $attempt->answers()->create([
                    'question_bank_id' => $question->id,
                    'submitted_answer' => $submittedAnswer,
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
            // Log the actual error for debugging
            Log::error("Exam Submission Failed for Attempt ID {$attempt->id}: " . $e->getMessage());
            return redirect()->route('parent.online-exam.index')->with('error', 'A server error occurred. Please try again.');
        }

        return redirect()->route('parent.online-exam.result', $attempt)->with('success', 'Exam submitted successfully!');
    }
    
/**
     * Display the result of a completed attempt with detailed analysis and rank.
     */
    public function result(OnlineExamAttempt $attempt)
    {
        // Security check
        if ($attempt->student_id != Session::get('active_student_id')) {
            abort(403);
        }

        // Eager load all necessary relationships for efficiency
        $attempt->load('exam.questions', 'answers.question');
        
        // --- CALCULATE RANK ---
        // Get all completed attempts for this exam
        $allAttempts = OnlineExamAttempt::where('online_exam_id', $attempt->online_exam_id)
            ->where('status', 'completed')
            ->whereNotNull('attempt_ended_at') // Ensure they have finished
            ->get()
            ->map(function ($a) {
                // Calculate time taken in seconds for sorting
                $a->time_taken_seconds = $a->attempt_ended_at->diffInSeconds($a->attempt_started_at);
                return $a;
            })
            // Sort by score (desc) and then by time taken (asc) as a tie-breaker
            ->sortByDesc('score')
            ->sortBy('time_taken_seconds')
            ->values(); // Reset keys to get a clean 0-indexed array

        $rank = 0;
        $totalRankedStudents = $allAttempts->count();

        // Find the current student's rank in the sorted list
        foreach ($allAttempts as $index => $rankedAttempt) {
            if ($rankedAttempt->id == $attempt->id) {
                $rank = $index + 1;
                break;
            }
        }

        // --- CALCULATE OTHER STATISTICS ---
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
                'question' => $question,
                'submitted_answer_key' => $answer->submitted_answer ?? null,
                'status' => $status,
            ];
        });

        $attemptedCount = $correctCount + $incorrectCount;
        $unansweredCount = $totalQuestions - $attemptedCount;
        $accuracy = ($attemptedCount > 0) ? round(($correctCount / $attemptedCount) * 100, 2) : 0;
        $timeTaken = $attempt->attempt_ended_at ? $attempt->attempt_ended_at->diff($attempt->attempt_started_at) : null;

        $chartData = [
            'correct' => $correctCount,
            'incorrect' => $incorrectCount,
            'unanswered' => $unansweredCount,
        ];
        
        return view('parent.online_exam.result', compact(
            'attempt', 'questionAnalysis', 'totalQuestions', 'attemptedCount',
            'accuracy', 'timeTaken', 'chartData', 'rank', 'totalRankedStudents'
        ));
    }
}