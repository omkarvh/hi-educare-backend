<?php

declare(strict_types=1);

namespace App\Apps\Tools\Student360\Controllers;

use App\Apps\Tools\Student360\Models\AppsStudent360Note;
use App\Apps\Tools\Student360\Services\Student360Service;
use App\Http\Controllers\Controller;
use App\Models\GeneratedDocument;
use App\Models\Student;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Yajra\DataTables\Facades\DataTables;

/**
 * Student360Controller — P0 scaffold.
 *
 * The defining behaviour: the student picker queries the `students` table
 * DIRECTLY (all statuses, all sessions) and never through
 * `Student::currentSession()` / `is_current`. That is what makes promoted,
 * graduated, left and readmitted students reachable — the one thing every
 * existing dashboard fails at.
 *
 * "Last known class" is derived from the latest `student_session` row, not
 * from the current academic session.
 */
class Student360Controller extends Controller
{
    /**
     * Landing page + global student search.
     *
     * Note: the Student model uses BelongsToSchool (global SchoolScope), so
     * every query here is automatically tenant-scoped.
     */
    /** Lifecycle statuses offered as roster filters. */
    private const FILTER_STATUSES = [
        Student::STATUS_ACTIVE,
        Student::STATUS_INACTIVE,
        Student::STATUS_LEFT,
        Student::STATUS_PASSED_OUT,
    ];

    public function index(Request $request): View
    {
        $status = in_array($request->get('status'), self::FILTER_STATUSES, true)
            ? $request->get('status')
            : null;

        // Status tallies for the stat cards (all students, school-scoped).
        $counts = Student::query()
            ->selectRaw('status, COUNT(*) as c')
            ->groupBy('status')
            ->pluck('c', 'status');
        $stats = [
            'total'      => (int) $counts->sum(),
            'active'     => (int) ($counts[Student::STATUS_ACTIVE] ?? 0),
            'inactive'   => (int) ($counts[Student::STATUS_INACTIVE] ?? 0),
            'left'       => (int) ($counts[Student::STATUS_LEFT] ?? 0),
            'passed_out' => (int) ($counts[Student::STATUS_PASSED_OUT] ?? 0),
        ];

        return view('apps.student360.index', compact('stats', 'status'));
    }

    /**
     * Server-side DataTables feed for the roster (matches the app's existing
     * Yajra-based lists). Returns every student, all statuses, all sessions —
     * "last known class" from the latest student_session, never is_current.
     */
    public function data(Request $request)
    {
        $query = Student::query()
            ->with(['sessions.schoolClass', 'sessions.section', 'sessions.academicSession']);

        if (in_array($request->get('status'), self::FILTER_STATUSES, true)) {
            $query->where('status', $request->get('status'));
        }

        return DataTables::eloquent($query)
            ->addIndexColumn()
            ->addColumn('student', function (Student $s) {
                $name = e($s->full_name);
                $img = e($s->photo_url);
                return '<div class="d-flex align-items-center">'
                    . '<img src="' . $img . '" class="img-circle mr-2" style="width:30px;height:30px;object-fit:cover;">'
                    . '<span>' . $name . '</span></div>';
            })
            ->addColumn('class_section', function (Student $s) {
                $enr = $this->lastEnrollment($s);
                if (! $enr) {
                    return '<span class="text-muted">No enrollment</span>';
                }
                $cls = e(optional($enr->schoolClass)->name ?? '—');
                $sec = optional($enr->section)->name;
                return $cls . ($sec ? ' <span class="text-muted">(' . e($sec) . ')</span>' : '');
            })
            ->addColumn('session', function (Student $s) {
                $enr = $this->lastEnrollment($s);
                return e($enr ? (optional($enr->academicSession)->name ?? '—') : '—');
            })
            ->addColumn('status_badge', function (Student $s) {
                return view('apps.student360.partials.status-badge', ['status' => $s->status])->render();
            })
            ->addColumn('action', function (Student $s) {
                return '<a href="' . route('school.apps.s360.show', $s)
                    . '" class="btn btn-sm btn-outline-success">Open <i class="fas fa-arrow-right ml-1"></i></a>';
            })
            ->filter(function ($query) use ($request) {
                if ($kw = trim((string) $request->input('search.value'))) {
                    $query->where(function ($w) use ($kw) {
                        $w->where('first_name', 'like', "%{$kw}%")
                            ->orWhere('middle_name', 'like', "%{$kw}%")
                            ->orWhere('last_name', 'like', "%{$kw}%")
                            ->orWhere('admission_no', 'like', "%{$kw}%")
                            ->orWhere('roll_no', 'like', "%{$kw}%")
                            ->orWhereRaw("CONCAT_WS(' ', first_name, middle_name, last_name) LIKE ?", ["%{$kw}%"]);
                    });
                }
            }, true)
            ->orderColumn('student', 'first_name $1')
            ->orderColumn('session', 'first_name $1')
            ->rawColumns(['student', 'class_section', 'status_badge', 'action'])
            ->make(true);
    }

    /**
     * Profile shell — header + the enrollment timeline spine (student_session).
     *
     * Route-model binding is school-scoped by the global SchoolScope, so a
     * cross-school id resolves to a 404. We re-assert it defensively to guard
     * against any future scope bypass (IDOR).
     */
    public function show(Request $request, Student $student, Student360Service $service): View
    {
        abort_unless($student->school_id === $request->user()->school_id, 404);

        $student->load([
            'sessions.schoolClass',
            'sessions.section',
            'sessions.academicSession',
        ]);

        // The spine: every year the student belonged to, newest first.
        $timeline = $student->sessions
            ->sortByDesc(fn ($s) => optional($s->academicSession)->start_date?->timestamp ?? 0)
            ->values();

        // Year switcher (governs the per-session academic panels ONLY). Defaults
        // to the latest year the student actually belonged to — never is_current,
        // which may be a year this student was never enrolled in.
        $sessionIds = $timeline->pluck('academic_session_id')->map(fn ($id) => (int) $id)->all();
        $selectedSessionId = (int) $request->get('session_id');
        if (! in_array($selectedSessionId, $sessionIds, true)) {
            $selectedSessionId = (int) ($timeline->first()->academic_session_id ?? 0);
        }
        $selectedSession = $selectedSessionId
            ? optional($timeline->firstWhere('academic_session_id', $selectedSessionId))->academicSession
            : null;

        return view('apps.student360.show', [
            'student'        => $student,
            'timeline'       => $timeline,
            'lastEnrollment' => $timeline->first(),
            // P1 lifetime panels (session-independent by design).
            'fees'           => $service->feeLedger($student),
            'wallet'         => $service->wallet($student),
            'documents'      => $service->documents($student),
            'notes'          => $service->notes($student),
            'currency'       => config('school.currency_symbol', '₹'),
            // P2 per-session academic panels (governed by the switcher).
            'selectedSessionId' => $selectedSessionId,
            'selectedSession'   => $selectedSession,
            'marks'             => $selectedSessionId ? $service->marks($student, $selectedSessionId) : collect(),
            'attendance'        => $selectedSession ? $service->attendance($student, $selectedSession) : ['available' => false],
            // P3 app-owned observations (the tool's only write surface).
            'appNotes'          => $service->appNotes($student),
            // P4 full lifecycle coverage.
            'lifecycle'         => $service->lifecycle($student),
        ]);
    }

    /**
     * Add a staff observation (app-owned note) to the student.
     */
    public function storeNote(Request $request, Student $student): RedirectResponse
    {
        abort_unless($student->school_id === $request->user()->school_id, 404);

        $validated = $request->validate([
            'body' => ['required', 'string', 'max:2000'],
        ]);

        AppsStudent360Note::create([
            'student_id'     => $student->id,
            'author_user_id' => $request->user()->id,
            'body'           => $validated['body'],
        ]);

        return redirect()
            ->route('school.apps.s360.show', $student)
            ->with('success', 'Observation added.');
    }

    /**
     * Delete an observation. Allowed for the author, school admins and
     * principals only.
     */
    public function destroyNote(Request $request, AppsStudent360Note $note): RedirectResponse
    {
        abort_unless($note->school_id === $request->user()->school_id, 404);

        $user = $request->user();
        $canDelete = $note->author_user_id === $user->id
            || in_array($user->user_type, ['school_admin', 'superadmin'], true)
            || $user->hasAnyRole(['school_admin', 'principal']);

        abort_unless($canDelete, 403, 'You cannot delete this observation.');

        $studentId = $note->student_id;
        $note->delete();

        return redirect()
            ->route('school.apps.s360.show', $studentId)
            ->with('success', 'Observation removed.');
    }

    /**
     * Export the profile as a PDF (lifetime summary + selected-session
     * academic record + observations).
     */
    public function pdf(Request $request, Student $student, Student360Service $service)
    {
        abort_unless($student->school_id === $request->user()->school_id, 404);

        $student->load([
            'sessions.schoolClass',
            'sessions.section',
            'sessions.academicSession',
        ]);

        $timeline = $student->sessions
            ->sortByDesc(fn ($s) => optional($s->academicSession)->start_date?->timestamp ?? 0)
            ->values();

        $sessionIds = $timeline->pluck('academic_session_id')->map(fn ($id) => (int) $id)->all();
        $selectedSessionId = (int) $request->get('session_id');
        if (! in_array($selectedSessionId, $sessionIds, true)) {
            $selectedSessionId = (int) ($timeline->first()->academic_session_id ?? 0);
        }
        $selectedSession = $selectedSessionId
            ? optional($timeline->firstWhere('academic_session_id', $selectedSessionId))->academicSession
            : null;

        $pdf = Pdf::loadView('apps.student360.pdf', [
            'student'         => $student,
            'timeline'        => $timeline,
            'lastEnrollment'  => $timeline->first(),
            'fees'            => $service->feeLedger($student),
            'wallet'          => $service->wallet($student),
            'documents'       => $service->documents($student),
            'notes'           => $service->notes($student),
            'currency'        => config('school.currency_symbol', '₹'),
            'selectedSession' => $selectedSession,
            'marks'           => $selectedSessionId ? $service->marks($student, $selectedSessionId) : collect(),
            'attendance'      => $selectedSession ? $service->attendance($student, $selectedSession) : ['available' => false],
            'appNotes'        => $service->appNotes($student),
            'lifecycle'       => $service->lifecycle($student),
            'generatedAt'     => now(),
        ]);

        $filename = 'student-360-' . ($student->admission_no ?: $student->id) . '.pdf';

        return $pdf->download($filename);
    }

    /**
     * Print an issued certificate (GeneratedDocument) as an inline PDF.
     *
     * Re-renders the archived HTML snapshot — same approach as the reports
     * ledger — but gated by the tool's own permission so any Student 360 user
     * can print without needing the reports dashboard permission.
     */
    public function printCertificate(Request $request, GeneratedDocument $document)
    {
        abort_unless($document->school_id === $request->user()->school_id, 404);

        $fullHtml = '<!DOCTYPE html><html><head>'
            . '<meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>'
            . '<style>body{margin:0;padding:0;}'
            . '.certificate-container{page-break-after:always;position:relative;}'
            . '.certificate-container:last-child{page-break-after:auto;}</style>'
            . '</head><body><div class="certificate-container">'
            . $document->html_content
            . '</div></body></html>';

        $pdf = Pdf::loadHTML($fullHtml)->setPaper('a4', 'portrait');

        $filename = \Illuminate\Support\Str::slug(
            $document->document_type . '-' . ($document->student->first_name ?? 'certificate')
        ) . '.pdf';

        // Inline stream so it opens in a new tab ready to print.
        return $pdf->stream($filename);
    }

    /**
     * The student's most recent enrollment row, ranked by the session's
     * start date (falling back to academic_session_id). Returns null for a
     * student that has never been enrolled in any session.
     */
    private function lastEnrollment(Student $student)
    {
        return $student->sessions
            ->sortByDesc(fn ($s) => optional($s->academicSession)->start_date?->timestamp ?? 0)
            ->first();
    }
}
