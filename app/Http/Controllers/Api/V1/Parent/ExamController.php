<?php

namespace App\Http\Controllers\Api\V1\Parent;

use App\Http\Controllers\Controller;
use App\Models\Exam;
use App\Models\ReportCardSetup;
use App\Models\Student;
use App\Models\StudentUploadedMarksheet;
use App\Services\MarkSheetService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Carbon\Carbon;

class ExamController extends Controller
{
    /**
     * Verify that the authenticated user (parent or student) owns the requested student.
     * Uses the same email-matching logic as ChildrenController.
     *
     * @throws \Illuminate\Database\Eloquent\ModelNotFoundException
     */
    private function authorizeStudentAccess(Request $request, array $with = []): Student
    {
        $user = $request->user();

        $query = Student::where('school_id', $user->school_id)
            ->where(function ($q) use ($user) {
                $q->where('guardian_email', $user->email)
                    ->orWhere('parent_email', $user->email)
                    ->orWhere('student_email', $user->email);

                // If the logged-in user is a student, also match by user_id
                if ($user->user_type === 'student') {
                    $q->orWhere('user_id', $user->id);
                }
            });

        if (!empty($with)) {
            $query->with($with);
        }

        return $query->findOrFail($request->student_id);
    }
    /**
     * Get a comprehensive list of all exams, schedules, and reports for a student.
     * This is the new "Exam Hub" endpoint.
     */
    public function index(Request $request)
    {
        $request->validate(['student_id' => 'required|exists:students,id']);
        $student = $this->authorizeStudentAccess($request, ['sessions.schoolClass']);

        // Get the student's current class and session
        $currentSession = $student->sessions->firstWhere('academicSession.is_current', true);
        if (!$currentSession) {
            return response()->json(['data' => []]); // Return empty if no current session
        }

        // Get all exams scheduled for the student's class
        $classExams = Exam::where('academic_session_id', $currentSession->academic_session_id)
            ->whereHas('schedules', function ($query) use ($currentSession) {
                $query->where('school_class_id', $currentSession->school_class_id);
            })
            ->with('admitCardSetting')
            ->latest('start_date')
            ->get();

        // Map the data into a clean structure for the Flutter app
        $gate = app(\App\Services\ExamGateService::class);

        $examData = $classExams->map(function ($exam) use ($student, $gate) {
            // Result restriction overlay (holds / withhold / schedule / fee lock).
            $resultAllowed = $gate->result($student, $exam)->allowed;

            // Admit-card release/lock gate — so the app can show the button's
            // locked state and reason up front instead of only on tap.
            $admitGate = $gate->admitCard($student, $exam);

            $reportCardSetup = $resultAllowed
                ? ReportCardSetup::where('is_published', true)
                    ->whereHas('exams', fn($q) => $q->where('exam_id', $exam->id))
                    ->first()
                : null;

            $uploadedMarksheet = $resultAllowed
                ? $student->uploadedMarksheets()
                    ->where('is_published', true)
                    ->where('exam_id', $exam->id)
                    ->first()
                : null;

            return [
                'id' => $exam->id,
                'name' => $exam->name,
                'start_date' => $exam->start_date->format('d M, Y'),
                'end_date' => $exam->end_date->format('d M, Y'),
                'has_schedule' => true, // Since we query based on this, it's always true
                'admit_card_available' => $admitGate->allowed,
                'admit_card_reason' => $admitGate->allowed ? null : $admitGate->reason,
                'report_card' => $reportCardSetup ? [
                    'id' => $reportCardSetup->id,
                    'title' => $reportCardSetup->name,
                    'type' => 'report_card'
                ] : null,
                'uploaded_marksheet' => $uploadedMarksheet ? [
                    'id' => $uploadedMarksheet->id,
                    'title' => $uploadedMarksheet->title,
                    'type' => 'uploaded_marksheet'
                ] : null,
            ];
        });

        return response()->json(['data' => $examData]);
    }

    /**
     * NEW METHOD: Get the data needed to build an Admit Card.
     */
    /**
     * Get the data needed to build an Admit Card.
     * THIS IS THE CORRECTED, MORE ROBUST VERSION.
     */
    public function getAdmitCardData(Request $request, Exam $exam)
    {
        $request->validate(['student_id' => 'required|exists:students,id']);

        // Eager load all relationships we will need to prevent multiple queries and errors
        $student = $this->authorizeStudentAccess($request, [
            'school',
            'sessions.schoolClass',
            'sessions.section',
            'sessions.academicSession',
        ]);

        // --- DEFENSIVE CHECK 1: Ensure student is in a current session ---
        $currentSession = $student->sessions->firstWhere('academicSession.is_current', true);
        if (!$currentSession) {
            // Return a 404 Not Found error instead of crashing
            return response()->json(['message' => 'Student is not enrolled in the current academic session.'], 404);
        }

        // --- DEFENSIVE CHECK 2: Ensure the school relationship is loaded ---
        if (!$student->school) {
            return response()->json(['message' => 'School data not found for this student.'], 500);
        }

        // --- RELEASE/LOCK GATE: same rule as web (release window, fee lock, holds) ---
        $gate = app(\App\Services\ExamGateService::class)
            ->admitCard($student, $exam->loadMissing('admitCardSetting'));
        if ($gate->denied()) {
            return response()->json(['message' => $gate->reason, 'code' => $gate->code], 403);
        }

        $schedule = $exam->schedules()
            ->with('subject:id,name,subject_code')
            ->where('school_class_id', $currentSession->school_class_id)
            ->orderBy('exam_date')
            ->orderBy('start_time')
            ->get()
            ->map(fn($item) => [
                'date' => Carbon::parse($item->exam_date)->format('d-m-Y'),
                'subject_name' => $item->subject->name ?? 'N/A', // Prevent error if subject is missing
                'subject_code' => $item->subject->subject_code ?? '',
                'time' => Carbon::parse($item->start_time)->format('h:i A') . ' - ' . Carbon::parse($item->end_time)->format('h:i A'),
                'room' => $item->room_number ?? 'N/A',
            ]);

        $admitCardData = [
            'exam_name' => $exam->name,
            'school_name' => $student->school->name,
            // --- DEFENSIVE CHECK 3: Handle null logo path ---
            'school_logo_url' => $student->school->logo ? \App\Support\Media::url($student->school->logo) : asset('images/placeholder.jpg'),
            'student_photo_url' => $student->photo_url, // Our accessor already handles null photos
            'student_details' => [
                'Student Name' => $student->full_name,
                'Father\'s Name' => $student->father_name,
                'Class' => ($currentSession->schoolClass->name ?? 'N/A') . ' - ' . ($currentSession->section->name ?? 'N/A'),
                'Admission No.' => $student->admission_no,
                'Roll No.' => $student->roll_no,
            ],
            'schedule' => $schedule,
        ];

        return response()->json(['data' => $admitCardData]);
    }

    /**
     * Generate and return the HTML for a system-generated report card.
     */
    public function showReportCard(Request $request, ReportCardSetup $setup, MarkSheetService $markSheetService)
    {
        $request->validate(['student_id' => 'required|exists:students,id']);
        $student = $this->authorizeStudentAccess($request, [
            'sessions.academicSession',
            'sessions.schoolClass',
            'sessions.section',
            'school',
        ]);

        // Security Check: Ensure the report card is published and belongs to the school.
        if (!$setup->is_published || $setup->school_id !== $student->school_id) {
            return response()->json(['error' => 'This report card is not available.'], 403);
        }

        // Result restriction overlay (holds / withhold / schedule / fee lock).
        $gate = app(\App\Services\ExamGateService::class)->resultForSetup($student, $setup);
        if ($gate->denied()) {
            return response()->json(['error' => $gate->reason, 'code' => $gate->code], 403);
        }

        // Defensive check: Ensure the student has a current session
        $currentSession = $student->sessions->firstWhere('academicSession.is_current', true);
        if (!$currentSession) {
            return response()->json(['error' => 'Student is not enrolled in the current academic session.'], 404);
        }

        try {
            // Use your existing service to generate the report card's HTML content
            $reportCardHtml = $markSheetService->generate($setup, $student);
            return response()->json(['html_content' => $reportCardHtml]);
        } catch (\Exception $e) {
            \Log::error('Student report card API failed: ' . $e->getMessage(), [
                'student_id' => $student->id,
                'setup_id' => $setup->id,
                'trace' => $e->getTraceAsString(),
            ]);
            return response()->json(['error' => 'Failed to generate report card. Please contact the school.'], 500);
        }
    }

    /**
     * Return the URL for a manually uploaded marksheet.
     */
    public function showUploadedMarksheet(Request $request, StudentUploadedMarksheet $marksheet)
    {
        $request->validate(['student_id' => 'required|exists:students,id']);

        // Ownership check: ensure parent/student owns this child
        $student = $this->authorizeStudentAccess($request);

        // Security Check: Ensure the requested marksheet belongs to the student and is published.
        if ((int) $marksheet->student_id !== $student->id || !$marksheet->is_published) {
            abort(403, 'This marksheet is not available.');
        }

        // Result restriction overlay (holds / withhold / schedule / fee lock).
        if ($marksheet->exam_id && ($exam = \App\Models\Exam::find($marksheet->exam_id))) {
            $gate = app(\App\Services\ExamGateService::class)->result($student, $exam);
            if ($gate->denied()) {
                abort(403, $gate->reason);
            }
        }

        return response()->json([
            'title' => $marksheet->title,
            'file_url' => \App\Support\Media::url($marksheet->file_path),
        ]);
    }

    /**
     * Stream a SERVER-rendered admit-card PDF (A4) for the active child.
     *
     * The document layout is owned by the backend (dompdf) so it is identical
     * on every device — the app only downloads and previews the bytes instead
     * of rebuilding the card on a phone-sized canvas.
     */
    public function downloadAdmitCardPdf(Request $request, Exam $exam)
    {
        $request->validate(['student_id' => 'required|exists:students,id']);

        $student = $this->authorizeStudentAccess($request, [
            'school',
            'sessions.schoolClass',
            'sessions.section',
            'sessions.academicSession',
        ]);

        $currentSession = $student->sessions->firstWhere('academicSession.is_current', true);
        if (!$currentSession) {
            return response()->json(['message' => 'Student is not enrolled in the current academic session.'], 404);
        }

        // Same release/lock gate as the JSON endpoint (release window, fee lock, holds).
        $gate = app(\App\Services\ExamGateService::class)
            ->admitCard($student, $exam->loadMissing('admitCardSetting'));
        if ($gate->denied()) {
            return response()->json(['message' => $gate->reason, 'code' => $gate->code], 403);
        }

        $schedule = $exam->schedules()
            ->with('subject:id,name,subject_code')
            ->where('school_class_id', $currentSession->school_class_id)
            ->orderBy('exam_date')
            ->orderBy('start_time')
            ->get();

        if ($schedule->isEmpty()) {
            return response()->json(['message' => 'Exam schedule not found for this class.'], 404);
        }

        $pdf = Pdf::loadView('parent.exams.admit_card_pdf', [
            'student'     => $student,
            'exam'        => $exam,
            'schedule'    => $schedule,
            'setting'     => $exam->admitCardSetting,
            'className'   => $currentSession->schoolClass->name ?? 'N/A',
            'sectionName' => $currentSession->section->name ?? 'N/A',
        ])->setPaper('a4', 'portrait')->setOption('isRemoteEnabled', true);

        return $pdf->stream('admit-card-' . $exam->id . '.pdf');
    }

    /**
     * Stream a SERVER-rendered report-card PDF (A4) for the active child.
     *
     * Reuses MarkSheetService (the exact same HTML the web portal renders) and
     * converts it to PDF with dompdf, so the app shows a finished document.
     */
    public function downloadReportCardPdf(Request $request, ReportCardSetup $setup, MarkSheetService $markSheetService)
    {
        $request->validate(['student_id' => 'required|exists:students,id']);
        $student = $this->authorizeStudentAccess($request, [
            'sessions.academicSession',
            'sessions.schoolClass',
            'sessions.section',
            'school',
        ]);

        if (!$setup->is_published || $setup->school_id !== $student->school_id) {
            return response()->json(['error' => 'This report card is not available.'], 403);
        }

        $gate = app(\App\Services\ExamGateService::class)->resultForSetup($student, $setup);
        if ($gate->denied()) {
            return response()->json(['error' => $gate->reason, 'code' => $gate->code], 403);
        }

        try {
            $html = $markSheetService->generate($setup, $student);
            $orientation = ($setup->orientation ?? 'portrait') === 'landscape' ? 'landscape' : 'portrait';

            $pdf = Pdf::loadHTML($html)
                ->setPaper('a4', $orientation)
                ->setOption('isRemoteEnabled', true);

            return $pdf->stream('report-card-' . $setup->id . '.pdf');
        } catch (\Throwable $e) {
            \Log::error('Student report card PDF API failed: ' . $e->getMessage(), [
                'student_id' => $student->id,
                'setup_id'   => $setup->id,
            ]);
            return response()->json(['error' => 'Failed to generate report card. Please contact the school.'], 500);
        }
    }
}
