<?php

namespace App\Http\Controllers\School\Exam;

use App\Http\Controllers\Controller;
use App\Jobs\GenerateBulkAdmitCardJob;
use App\Models\AcademicSession;
use App\Models\Exam;
use App\Models\ExamStudentHold;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\Student;
use App\Services\AdmitCardFallbackService;
use App\Services\AdmitCardRenderer;
use App\Services\ExamGateService;
use App\Support\AcademicContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

class AdmitCardController extends Controller
{
    public function __construct(
        private ExamGateService $gate,
        private AdmitCardRenderer $renderer,
        private AdmitCardFallbackService $templates,
    ) {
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
        $exams = Exam::with('academicSession', 'admitCardSetting', 'classes')
            ->forSession(\App\Support\AcademicContext::effectiveId())
            ->latest()
            ->get();
        $classes = SchoolClass::orderedByLevel()->get();
        $sections = collect();
        $students = collect();
        $holds = collect();
        $selectedExam = null;
        $canOverride = Auth::user()->can('exam.admit_card.override');

        $selectedExamId = $request->input('exam_id');
        $selectedClassId = $request->input('class_id');
        $selectedSectionId = $request->input('section_id');

        // Narrow the class picker to the exam's declared scope; an exam with no
        // scope rows still offers every class (pre-scope behaviour).
        if ($selectedExamId && ($scopedExam = $exams->firstWhere('id', (int) $selectedExamId))
            && !$scopedExam->appliesToAllClasses()) {
            $classes = $classes->whereIn('id', $scopedExam->classes->pluck('id'))->values();
        }

        if ($selectedClassId) {
            $sections = Section::where('school_class_id', $selectedClassId)->get();
        }

        if ($selectedExamId && $selectedClassId && $selectedSectionId) {
            $selectedExam = $exams->firstWhere('id', (int) $selectedExamId);
            $currentSession = $this->workingSession();
            if ($currentSession && $selectedExam) {
                // An admit card is permission to sit an exam, so a child whose exit
                // is recorded must not be issued one. Register-based rather than
                // onRoster() so a past session's cards stay reprintable.
                $enr = Student::ENROLLMENT_ALIAS;

                $students = Student::onRegister($currentSession->id)
                    ->withoutExited()
                    ->with('studentFees')
                    ->where("{$enr}.school_class_id", $selectedClassId)
                    ->where("{$enr}.section_id", $selectedSectionId)
                    ->orderByRaw('CAST(students.roll_no AS UNSIGNED) ASC')
                    ->get();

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

        // Gates the background bulk-PDF option: without a browser engine the job
        // would queue, run and produce nothing.
        $hasPdfEngine = app(\App\Services\Pdf\PdfRenderer::class)->available();

        return view('school.exams.admit_cards.index', compact(
            'exams', 'classes', 'sections', 'students', 'holds', 'selectedExam', 'canOverride',
            'selectedExamId', 'selectedClassId', 'selectedSectionId', 'hasPdfEngine'
        ));
    }

    public function download(Request $request)
    {
        $request->validate([
            'exam_id' => 'required|exists:exams,id',
            'class_id' => 'required|exists:school_classes,id',
            'section_id' => 'required|exists:sections,id',
            'student_id' => 'nullable|exists:students,id',
            'per_page'   => 'nullable|integer|in:1,2,4',
        ]);

        $exam = Exam::with('admitCardSetting')->findOrFail($request->exam_id);
        $currentSession = $this->workingSession();
        $canOverride = Auth::user()->can('exam.admit_card.override');

        if (!$currentSession) {
            return back()->with('error', 'No active academic session found.');
        }

        $enr = Student::ENROLLMENT_ALIAS;

        $query = Student::onRegister($currentSession->id)
            ->withoutExited()
            ->with(['school', 'studentFees', 'sessions' => function($q) use ($currentSession) {
                $q->where('academic_session_id', $currentSession->id)->with(['schoolClass', 'section']);
            }])
            ->where("{$enr}.school_class_id", $request->class_id)
            ->where("{$enr}.section_id", $request->section_id)
            ->orderByRaw('CAST(students.roll_no AS UNSIGNED) ASC');

        if ($request->filled('student_id')) {
            $query->where('students.id', $request->student_id);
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

        // The design is the school's, not ours: resolve the template (exam choice →
        // school default → auto-provisioned classic) and render each card through it.
        $template = $this->templates->resolveTemplate(Auth::user()->school, $setting);

        $sessionId = $currentSession->id;

        $cards = $students->map(function (Student $student) use ($exam, $setting, $schedule, $template, $sessionId) {
            $enrolment = $student->sessions->first();

            // Trim the class schedule to the subjects THIS student actually sits:
            // compulsory papers always, electives only if chosen. A student with no
            // elective choice recorded keeps the full schedule (unchanged behaviour).
            $studentSchedule = $this->renderer->scheduleForStudent($student, $schedule, $sessionId);

            return $this->renderer->render(
                $template->content,
                $student,
                $exam,
                $setting,
                $studentSchedule,
                [
                    'class_name'   => optional(optional($enrolment)->schoolClass)->name,
                    'section_name' => optional(optional($enrolment)->section)->name,
                ]
            );
        })->all();

        return view('school.exams.admit_cards.rendered', [
            'cards'   => $cards,
            'title'   => 'Admit Card - ' . $exam->name,
            'perPage' => (int) $request->input('per_page', 1),
        ]);
    }

    /**
     * Queue a whole class's admit cards as one PDF.
     *
     * The interactive print is fine for a section; a large class through headless
     * Chrome belongs off the request, where it cannot hit a gateway timeout.
     */
    public function bulkDownloadQueued(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'exam_id'    => 'required|exists:exams,id',
            'class_id'   => 'required|exists:school_classes,id',
            'section_id' => 'required|exists:sections,id',
            'per_page'   => 'nullable|integer|in:1,2,4',
        ]);

        $session = $this->workingSession();

        if (!$session) {
            return back()->with('error', 'No active academic session found.');
        }

        // The session the user is actually looking at, handed over explicitly —
        // the job runs outside the request, where the pin is invisible.
        GenerateBulkAdmitCardJob::dispatch(
            (int) $validated['exam_id'],
            (int) $validated['class_id'],
            (int) $validated['section_id'],
            (int) Auth::id(),
            (int) $session->id,
            (int) ($validated['per_page'] ?? 1),
            Auth::user()->can('exam.admit_card.override'),
        );

        return back()->with(
            'success',
            '✅ Admit card generation has started in the background. You will get a notification with the download link when it is ready.',
        );
    }

    /**
     * Serve a stored bulk admit card PDF, from the link in the notification.
     *
     * Security: the decoded path must sit inside admit-cards/bulk/ and contain no
     * traversal, or this becomes an arbitrary-file-read endpoint.
     */
    public function downloadBulkFile(Request $request)
    {
        $encoded = $request->query('path');
        if (!$encoded) {
            abort(400, 'Missing file path.');
        }

        $relativePath = base64_decode($encoded, strict: true);
        if ($relativePath === false) {
            abort(400, 'Invalid file path encoding.');
        }

        if (!str_starts_with($relativePath, 'admit-cards/bulk/') || str_contains($relativePath, '..')) {
            abort(403, 'Access denied.');
        }

        $absolutePath = Storage::disk('local')->path($relativePath);

        // An expired link must explain itself. abort(404, '…') looks like it does
        // that, but the app renders a themed 404 page and throws the message away
        // — the admin gets a bare "Page Not Found" with no idea why.
        if (!file_exists($absolutePath)) {
            return redirect()->route('school.admit-cards.index')->with(
                'error',
                'That admit card PDF is no longer available — generated files are removed after 24 hours. '
                . 'Pick the exam and ' . term('class', lower: true) . ' again and regenerate it.'
            );
        }

        return response()->download($absolutePath, basename($absolutePath), [
            'Content-Type' => 'application/pdf',
        ]);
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
