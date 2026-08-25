<?php

namespace App\Http\Controllers\Parent;

use App\Http\Controllers\Controller;
use App\Models\Exam;
use App\Models\ExamSchedule;
use App\Models\ReportCardSetup;
use App\Models\Student;
use App\Services\AdmitCardFallbackService;
use App\Services\AdmitCardRenderer;
use App\Services\ExamGateService;
use App\Services\MarkSheetService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Session;

class ExamController extends Controller
{
    public function __construct(private ExamGateService $gate)
    {
    }

    public function index()
    {
        $studentId = Session::get('active_student_id');
        // Eager load all necessary relationships at once for efficiency
        $student = Student::with('school', 'sessions.schoolClass', 'sessions.section', 'sessions.academicSession')->find($studentId);

        // A single check for the student is better
        if (!$student) {
            abort(404, 'Student not found.');
        }

        // --- THE FIX IS HERE: ADDING CHECKS ---
        $currentSession = $student->sessions->firstWhere('academicSession.is_current', true);

        // WHAT TO DO IF NO CURRENT SESSION IS FOUND?
        // This is the most likely cause of the 500 error.
        if (!$currentSession) {
            // Instead of crashing, we'll just show an empty page.
            return view('parent.exams.index', ['student' => $student, 'examsWithData' => collect()]);
        }
        // --- END FIX ---

        // The rest of your logic...
        $classExams = Exam::where('academic_session_id', $currentSession->academic_session_id)
            ->whereHas('schedules', function ($query) use ($currentSession) {
                $query->where('school_class_id', $currentSession->school_class_id);
            })
            ->with(['schedules' => function($q) use ($currentSession) {
                $q->where('school_class_id', $currentSession->school_class_id)->with('subject');
            }, 'admitCardSetting'])
            ->latest('start_date')
            ->get();

        $examsWithData = $classExams->map(function ($exam) use ($student) {
            // Result restriction overlay (holds / withhold / schedule / fee lock).
            $resultGate = $this->gate->result($student, $exam);

            $reportCardSetup = ReportCardSetup::where('is_published', true)
                ->whereHas('exams', fn($q) => $q->where('exam_id', $exam->id))
                ->first();

            $uploadedMarksheet = $student->uploadedMarksheets()
                ->where('is_published', true)
                ->where('exam_id', $exam->id)
                ->first();

            return (object) [
                'exam' => $exam,
                'schedules' => $exam->schedules,
                // Admit card visibility is now driven by the release/lock gate,
                // decoupled from the report card.
                'admitCardGate' => $this->gate->admitCard($student, $exam),
                // Results show only when the channel is published AND not restricted.
                'resultGate' => $resultGate,
                'reportCardSetup' => $resultGate->allowed ? $reportCardSetup : null,
                'uploadedMarksheet' => $resultGate->allowed ? $uploadedMarksheet : null,
                'resultRestrictedButReady' => $resultGate->denied() && ($reportCardSetup || $uploadedMarksheet),
            ];
        });

        return view('parent.exams.index', compact('student', 'examsWithData'));
    }

    public function downloadAdmitCard(Exam $exam)
    {
        $studentId = Session::get('active_student_id');
        $student = Student::with('school', 'sessions.schoolClass', 'sessions.section')->findOrFail($studentId);

        // Single source of truth: the release/lock gate (release window, fee lock, holds).
        $gate = $this->gate->admitCard($student, $exam->load('admitCardSetting'));
        if ($gate->denied()) {
            abort(403, $gate->reason);
        }

        $currentSession = $student->sessions()
            ->whereHas('academicSession', function ($query) {
                $query->where('is_current', true);
            })->first();

        if (!$currentSession) {
            abort(404, 'Student not found in the current academic session.');
        }

        $schedule = $exam->schedules()
            ->with('subject')
            ->where('school_class_id', $currentSession->school_class_id)
            ->orderBy('exam_date')
            ->orderBy('start_time')
            ->get();

        if ($schedule->isEmpty()) {
            abort(404, 'Exam schedule not found for this class.');
        }

        $setting = $exam->admitCardSetting;

        // Same design the school office prints — one template, three surfaces.
        $template = app(AdmitCardFallbackService::class)->resolveTemplate($student->school, $setting);

        $renderer = app(AdmitCardRenderer::class);

        // Only the papers this child actually sits — electives they didn't choose
        // must not appear on the parent's copy of the admit card either.
        $schedule = $renderer->scheduleForStudent($student, $schedule, $currentSession->academic_session_id);

        $card = $renderer->render(
            $template->content,
            $student,
            $exam,
            $setting,
            $schedule,
            [
                'class_name'   => optional($currentSession->schoolClass)->name,
                'section_name' => optional($currentSession->section)->name,
            ]
        );

        return view('school.exams.admit_cards.rendered', [
            'cards' => [$card],
            'title' => 'Admit Card - ' . $exam->name,
        ]);
    }

    public function showReportCard(ReportCardSetup $setup, MarkSheetService $markSheetService)
    {
        if (!$setup->is_published) {
            abort(403, 'This report card has not been published.');
        }
        $studentId = Session::get('active_student_id');
        $student = Student::findOrFail($studentId);

        // Apply the result restriction overlay (holds / withhold / schedule / fee lock).
        $gate = $this->gate->resultForSetup($student, $setup);
        if ($gate->denied()) {
            abort(403, $gate->reason);
        }
        $reportCardHtml = $markSheetService->generate($setup, $student);
        return view('parent.exams.show', [
            'student' => $student,
            'setup' => $setup,
            'reportCardHtml' => $reportCardHtml,
        ]);
    }
}