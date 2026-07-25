<?php

namespace App\Http\Controllers\School\Exam;

use App\Http\Controllers\Controller;
use App\Models\AcademicSession;
use App\Models\Exam;
use App\Models\ExamStudentHold;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\Student;
use App\Services\ExamGateService;
use App\Support\AcademicContext;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AdmitCardController extends Controller
{
    public function __construct(private ExamGateService $gate)
    {
    }

    /**
     * The session the user is actually working in: the AcademicContext override
     * when one is set (multi-session support), otherwise the `is_current` session.
     */
    private function workingSession(): ?AcademicSession
    {
        return ($sid = AcademicContext::getSessionId())
            ? AcademicSession::find($sid)
            : AcademicSession::where('is_current', true)->first();
    }

    public function index(Request $request)
    {
        $exams = Exam::with('academicSession', 'admitCardSetting')
            ->forSession(\App\Support\AcademicContext::effectiveId())
            ->latest()
            ->get();
        $classes = SchoolClass::all();
        $sections = collect();
        $students = collect();
        $holds = collect();
        $selectedExam = null;
        $canOverride = Auth::user()->can('exam.admit_card.override');

        $selectedExamId = $request->input('exam_id');
        $selectedClassId = $request->input('class_id');
        $selectedSectionId = $request->input('section_id');

        if ($selectedClassId) {
            $sections = Section::where('school_class_id', $selectedClassId)->get();
        }

        if ($selectedExamId && $selectedClassId && $selectedSectionId) {
            $selectedExam = $exams->firstWhere('id', (int) $selectedExamId);
            $currentSession = $this->workingSession();
            if ($currentSession && $selectedExam) {
                $students = Student::with('studentFees')->whereHas('sessions', function ($query) use ($selectedClassId, $selectedSectionId, $currentSession) {
                    $query->where('school_class_id', $selectedClassId)
                        ->where('section_id', $selectedSectionId)
                        ->where('academic_session_id', $currentSession->id);
                })->orderByRaw('CAST(roll_no AS UNSIGNED) ASC')->get();

                // Active admit-card holds for this exam, keyed by student.
                $holds = ExamStudentHold::where('exam_id', $selectedExam->id)
                    ->active()->forScope('admit_card')
                    ->get()->keyBy('student_id');

                // Attach a gate result to each student for status display.
                $students->each(function (Student $student) use ($selectedExam, $canOverride) {
                    $student->setAttribute('gate', $this->gate->admitCard($student, $selectedExam, $canOverride));
                });
            }
        }

        return view('school.exams.admit_cards.index', compact(
            'exams', 'classes', 'sections', 'students', 'holds', 'selectedExam', 'canOverride',
            'selectedExamId', 'selectedClassId', 'selectedSectionId'
        ));
    }

    public function download(Request $request)
    {
        $request->validate([
            'exam_id' => 'required|exists:exams,id',
            'class_id' => 'required|exists:school_classes,id',
            'section_id' => 'required|exists:sections,id',
            'student_id' => 'nullable|exists:students,id',
        ]);

        $exam = Exam::with('admitCardSetting')->findOrFail($request->exam_id);
        $currentSession = $this->workingSession();
        $canOverride = Auth::user()->can('exam.admit_card.override');

        if (!$currentSession) {
            return back()->with('error', 'No active academic session found.');
        }

        $query = Student::with(['school', 'studentFees', 'sessions' => function($q) use ($currentSession) {
            $q->where('academic_session_id', $currentSession->id)->with(['schoolClass', 'section']);
        }])
        ->whereHas('sessions', function ($query) use ($request, $currentSession) {
            $query->where('school_class_id', $request->class_id)
                ->where('section_id', $request->section_id)
                ->where('academic_session_id', $currentSession->id);
        })->orderByRaw('CAST(roll_no AS UNSIGNED) ASC');

        if ($request->filled('student_id')) {
            $query->where('id', $request->student_id);
        }

        $students = $query->get();

        if ($students->isEmpty()) {
            return back()->with('error', 'No students found for the selected criteria.');
        }

        // Enforce the release/lock gate. Single-student requests surface the exact
        // reason; bulk requests silently skip locked students.
        if ($request->filled('student_id')) {
            $gate = $this->gate->admitCard($students->first(), $exam, $canOverride);
            if ($gate->denied()) {
                return back()->with('error', 'Admit card not available: ' . $gate->reason);
            }
        } else {
            $students = $students->filter(
                fn (Student $s) => $this->gate->admitCard($s, $exam, $canOverride)->allowed
            )->values();

            if ($students->isEmpty()) {
                return back()->with('error', 'No eligible students — all are locked (not released, fee dues, or on hold). Adjust the Admit Card Settings or clear the locks.');
            }
        }

        $schedule = $exam->schedules()
            ->with('subject')
            ->where('school_class_id', $request->class_id)
            ->orderBy('exam_date')
            ->orderBy('start_time')
            ->get();

        if ($schedule->isEmpty()) {
            return back()->with('error', 'No exam schedule found for this ' . term('class', lower: true) . '. Please create a schedule first before generating admit cards.');
        }

        $setting = $exam->admitCardSetting;

        return view('school.exams.admit_cards.print', compact('exam', 'students', 'schedule', 'setting'));
    }

    /**
     * Place or release an admit-card hold for a single student.
     */
    public function toggleHold(Request $request)
    {
        $request->validate([
            'exam_id'    => 'required|exists:exams,id',
            'student_id' => 'required|exists:students,id',
            'reason'     => 'nullable|string|max:255',
        ]);

        $hold = ExamStudentHold::where('exam_id', $request->exam_id)
            ->where('student_id', $request->student_id)
            ->active()->forScope('admit_card')
            ->first();

        if ($hold) {
            $hold->update(['released_at' => now(), 'released_by' => Auth::id()]);
            return back()->with('success', 'Admit card hold released.');
        }

        ExamStudentHold::create([
            'exam_id'    => $request->exam_id,
            'student_id' => $request->student_id,
            'scope'      => 'admit_card',
            'reason'     => $request->reason,
            'held_by'    => Auth::id(),
        ]);

        return back()->with('success', 'Admit card placed on hold for this student.');
    }
}
