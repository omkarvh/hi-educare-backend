<?php

namespace App\Http\Controllers\School\Exam;

use App\Http\Controllers\Controller;
use App\Models\OnlineExam;
use App\Models\OnlineExamAttempt;
use App\Models\QuestionBank;
use App\Models\SchoolClass;
use App\Models\Subject;
use App\Models\Student;
use App\Models\AcademicSession;
use App\Notifications\OnlineExamPublishedNotification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class OnlineExamController extends Controller
{
    /**
     * Display a listing of the online exams.
     */
    public function index(Request $request)
    {
        $showAll = $request->query('session') === 'all';

        // online_exams has no session FK — scope by the effective session's
        // date window (Recipe B). Undated sessions fall back to no filter.
        $window = $showAll ? null : \App\Support\AcademicContext::effectiveWindow();

        $exams = OnlineExam::with('section.schoolClass', 'subject')
            ->when($window, fn ($q) => $q->whereBetween('start_time', $window))
            ->latest()
            ->get();

        return view('school.exams.online_exam.index', compact('exams', 'showAll'));
    }

    /**
     * Show the form for creating a new online exam.
     */
    public function create()
    {
        $classes = SchoolClass::all();
        $subjects = Subject::all();
        return view('school.exams.online_exam.create', compact('classes', 'subjects'));
    }

    /**
     * Store a newly created online exam in storage.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'school_class_id' => 'required|exists:school_classes,id',
            'section_id' => 'required|exists:sections,id',
            'subject_id' => 'required|exists:subjects,id',
            'duration_minutes' => 'required|integer|min:1',
            'start_time' => 'required|date',
            'end_time' => 'required|date|after:start_time',
            'passing_marks' => 'required|integer|min:0',
            'questions' => 'required|array|min:1',
            'questions.*' => 'exists:question_banks,id',
        ]);

        try {
            DB::beginTransaction();
            
            // Calculate total marks based on selected questions
            $totalMarks = QuestionBank::whereIn('id', $validated['questions'])->sum('marks');

            $examData = $validated;
            $examData['total_marks'] = $totalMarks;
            // The 'status' field is now handled by the model's accessor, so we don't need to set it here.

            $exam = OnlineExam::create($examData);

            // Attach the selected questions to the exam
            $exam->questions()->attach($validated['questions']);

            DB::commit();
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Failed to create exam. ' . $e->getMessage())->withInput();
        }

        // Notify the affected class/section's parents that an exam is published.
        // Fail-safe: a notification error must never break exam creation.
        $this->notifyExamPublished($exam);

        return redirect()->route('school.online-exam.manage-exams.index')->with('success', 'Online exam created successfully.');
    }

    /**
     * Dispatch the online_exam_publish notification to active students of the
     * exam's class & section (current academic session), via their parent
     * account (falling back to the student's own account).
     */
    private function notifyExamPublished(OnlineExam $exam): void
    {
        try {
            if (!$exam->school) {
                return;
            }

            $currentSession = AcademicSession::where('school_id', $exam->school_id)
                ->where('is_current', true)
                ->first();

            if (!$currentSession) {
                return;
            }

            $students = Student::where('status', 'active')
                ->whereHas('sessions', function ($q) use ($exam, $currentSession) {
                    $q->where('school_class_id', $exam->school_class_id)
                      ->where('section_id', $exam->section_id)
                      ->where('academic_session_id', $currentSession->id);
                })
                ->with(['parent.user', 'user'])
                ->get();

            foreach ($students as $student) {
                $notifiable = null;
                if ($student->parent && $student->parent->user) {
                    $notifiable = $student->parent->user;
                } elseif ($student->user) {
                    $notifiable = $student->user;
                }

                if ($notifiable) {
                    $notifiable->notify(new OnlineExamPublishedNotification($exam, $student));
                }
            }
        } catch (\Throwable $e) {
            Log::error('[OnlineExam] publish notification failed: ' . $e->getMessage());
        }
    }

    /**
     * Remove the specified online exam from storage.
     */
    public function destroy(OnlineExam $manage_exam)
    {
        // Block deletion if students have attempted this exam
        if ($manage_exam->attempts()->exists()) {
            return back()->with('error', 'Cannot delete this exam because students have already attempted it. Delete their attempts first or archive the exam instead.');
        }

        $manage_exam->questions()->detach();
        $manage_exam->delete();
        return back()->with('success', 'Exam deleted successfully.');
    }
    
    /**
     * Fetch questions via AJAX for the create form.
     */
    public function getQuestions(Request $request)
    {
        $request->validate([
            'school_class_id' => 'required|exists:school_classes,id',
            'subject_id' => 'required|exists:subjects,id',
        ]);
        
        $questions = QuestionBank::where('school_class_id', $request->school_class_id)
            ->where('subject_id', $request->subject_id)
            ->get();
            
        return response()->json($questions);
    }

    /**
     * Show the overall results and summary for a specific exam.
     */
    public function showResults(OnlineExam $manage_exam)
    {
        $exam = $manage_exam;
        // Eager load attempts and the associated student details for efficiency
        $exam->load('attempts.student');

        $attempts = $exam->attempts;

        return view('school.exams.online_exam.results', compact('exam', 'attempts'));
    }

    /**
     * Show an individual student's detailed answer sheet.
     * THIS METHOD IS NOW FULLY FIXED.
     */
    public function showStudentResult(OnlineExamAttempt $attempt)
    {
        // Security check
        if ($attempt->school_id !== auth()->user()->school_id) {
            abort(403, 'Unauthorized action.');
        }

        $attempt->load('exam.questions', 'answers.question');
        
        // --- CALCULATE RANK ---
        $allAttempts = OnlineExamAttempt::where('online_exam_id', $attempt->online_exam_id)
            ->where('status', 'completed')->whereNotNull('attempt_ended_at')->get()
            ->map(function ($a) {
                $a->time_taken_seconds = $a->attempt_ended_at->diffInSeconds($a->attempt_started_at);
                return $a;
            })->sortByDesc('score')->sortBy('time_taken_seconds')->values();

        $rank = 0;
        $totalRankedStudents = $allAttempts->count();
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
                $status = $answer->is_correct ? 'correct' : 'incorrect';
                if($answer->is_correct) $correctCount++; else $incorrectCount++;
            }
            return ['question' => $question, 'submitted_answer_key' => $answer->submitted_answer ?? null, 'status' => $status];
        });

        $attemptedCount = $correctCount + $incorrectCount;
        $unansweredCount = $totalQuestions - $attemptedCount;
        $accuracy = ($attemptedCount > 0) ? round(($correctCount / $attemptedCount) * 100, 2) : 0;
        $timeTaken = $attempt->attempt_ended_at ? $attempt->attempt_ended_at->diff($attempt->attempt_started_at) : null;

        $chartData = ['correct' => $correctCount, 'incorrect' => $incorrectCount, 'unanswered' => $unansweredCount];
        
        return view('parent.online_exam.result', compact(
            'attempt', 'questionAnalysis', 'totalQuestions', 'attemptedCount',
            'accuracy', 'timeTaken', 'chartData', 'rank', 'totalRankedStudents'
        ));
    }
}
