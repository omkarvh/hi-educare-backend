<?php

namespace App\Http\Controllers\School\Student;

use App\Http\Controllers\Controller;
use App\Models\Student;
use App\Services\Student\StudentExitData;
use App\Services\Student\StudentLifecycleException;
use App\Services\Student\StudentLifecycleService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/**
 * Suspend / exit / re-enable a student.
 *
 * The two are deliberately different acts and used to be the same button:
 *
 *   HOLD  — a temporary suspension. The person goes `inactive` and the
 *           enrollment is KEPT, so re-enabling puts them back in their class.
 *   EXIT  — they have left for good. Person `left`/`passed_out`, enrollment
 *           closed, plan seat freed, and the exit recorded (why, when, from
 *           which class, under which TC number).
 *
 * Everything routes through StudentLifecycleService. Writing `students.status`
 * here directly — which this controller used to do — leaves the enrollment
 * `active`, so the "disabled" student stays on the roster and keeps consuming a
 * plan seat. That silent drift is the bug this class exists to not reintroduce.
 *
 * @see docs/student-exit-tc-plan.md
 */
class DisableStudentController extends Controller
{
    public function __construct(private StudentLifecycleService $lifecycle) {}

    /**
     * Display a listing of all non-active students.
     */
    public function index()
    {
        // S3 FIX: Scope disabled students to the current school
        $disabledStudents = Student::where('school_id', auth()->user()->school_id)
            ->where('status', '!=', Student::STATUS_ACTIVE)
            ->with(['exitClass', 'exitedBy'])
            ->latest()
            ->get();

        return view('school.student.disabled.index', compact('disabledStudents'));
    }

    /**
     * Update the status of a specific student (hold, exit, or re-enable).
     */
    public function updateStatus(Request $request, Student $student): RedirectResponse
    {
        // S3 FIX: Ensure student belongs to current user's school
        if ($student->school_id !== auth()->user()->school_id) {
            abort(404);
        }

        $mode = $this->resolveMode($request);
        $request->merge(['mode' => $mode]); // so required_if fires for legacy `status=` posts too

        if ($mode === 'exit') {
            Gate::authorize('student.exit.manage');
        }

        $validated = $request->validate([
            'reason_for_leaving' => 'nullable|string|max:1000',
            'exit_type'    => 'required_if:mode,exit|nullable|string|in:' . implode(',', array_keys(Student::EXIT_TYPES)),
            'leaving_date' => 'required_if:mode,exit|nullable|date|before_or_equal:today',
            'tc_number'    => 'nullable|string|max:40',
            'tc_issued_on' => 'nullable|date',
        ]);

        try {
            match ($mode) {
                'exit'       => $this->lifecycle->recordExit($student, new StudentExitData(
                    exitType:     $validated['exit_type'],
                    leavingDate:  Carbon::parse($validated['leaving_date']),
                    reason:       $validated['reason_for_leaving'] ?? null,
                    tcNumber:     $validated['tc_number'] ?? null,
                    tcIssuedOn:   isset($validated['tc_issued_on']) ? Carbon::parse($validated['tc_issued_on']) : null,
                )),
                'reactivate' => $this->lifecycle->reactivate($student),
                default      => $this->lifecycle->suspend($student, $validated['reason_for_leaving'] ?? null),
            };
        } catch (StudentLifecycleException $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }

        return redirect()->back()->with('success', match ($mode) {
            'exit'       => 'Exit recorded. ' . $student->full_name . ' is no longer on the roll.',
            'reactivate' => 'Student has been re-enabled.',
            default      => 'Student has been put on hold.',
        });
    }

    /**
     * Undo an exit recorded in error.
     */
    public function cancelExit(Request $request, Student $student): RedirectResponse
    {
        if ($student->school_id !== auth()->user()->school_id) {
            abort(404);
        }

        Gate::authorize('student.exit.manage');

        $validated = $request->validate([
            'reason' => 'nullable|string|max:1000',
        ]);

        try {
            $this->lifecycle->cancelExit($student, $validated['reason'] ?? null);
        } catch (StudentLifecycleException $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }

        return redirect()->back()->with('success', 'Exit cancelled. ' . $student->full_name . ' is back on the roll.');
    }

    /**
     * `mode` is the new, explicit contract. Older forms (and the re-enable button
     * on the disabled list) post a bare `status`, so keep translating that rather
     * than break links and bookmarks.
     */
    private function resolveMode(Request $request): string
    {
        $mode = $request->input('mode');

        if (in_array($mode, ['hold', 'exit', 'reactivate'], true)) {
            return $mode;
        }

        return match ($request->input('status')) {
            Student::STATUS_ACTIVE => 'reactivate',
            Student::STATUS_LEFT   => 'exit',
            default                => 'hold',
        };
    }
}
