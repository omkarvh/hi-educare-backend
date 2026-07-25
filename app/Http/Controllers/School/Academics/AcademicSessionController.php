<?php

namespace App\Http\Controllers\School\Academics;

use App\Http\Controllers\Controller;
use App\Models\AcademicSession;
use App\Services\Academic\AcademicYearService;
use Illuminate\Http\Request;

class AcademicSessionController extends Controller
{
    public function index()
    {
        // "Students" = the year's REGISTER. This screen is the index of years, so each
        // row must report how big that year actually was. Counting only still-active
        // enrolments made every past session shrink towards zero as its students were
        // promoted out — a closed year reading "0 students" is simply false.
        $sessions = AcademicSession::withCount('registeredStudents as students_count')->ordered()->get();
        return view('school.academics.academic-sessions.index', compact('sessions'));
    }

    public function create()
    {
        return view('school.academics.academic-sessions.create');
    }

    public function store(Request $request, AcademicYearService $years)
    {
        $schoolId = auth()->user()->school_id;

        $request->validate([
            'name' => 'required|string|max:255|unique:academic_sessions,name,NULL,id,school_id,' . $schoolId,
            'start_date' => 'nullable|date',
            'end_date' => 'nullable|date|after:start_date',
            'status' => 'nullable|in:draft,upcoming,active,archived',
        ]);

        if ($overlap = $this->overlap($schoolId, $request->start_date, $request->end_date)) {
            return back()->withInput()->with('error', $overlap);
        }

        [$code, $short] = AcademicSession::deriveCodeAndShort($request->name, $request->start_date, $request->end_date);

        // A school must always have exactly one current session.
        $isFirstSession = AcademicSession::count() === 0;

        $session = AcademicSession::create([
            'name' => $request->name,
            'start_date' => $request->start_date ?: null,
            'end_date' => $request->end_date ?: null,
            'status' => $request->status ?: AcademicSession::STATUS_ACTIVE,
            'code' => $code,
            'short_label' => $short,
            'created_by' => auth()->id(),
            'is_current' => false,
        ]);

        // Honour the admin's choice, but force the very first session to be current
        // so the invariant holds. setCurrent() flips the others atomically.
        if ($request->has('is_current') || $isFirstSession) {
            $years->setCurrent($session);
        }

        return redirect()->route('school.academic-sessions.index')->with('success', 'Academic Session created successfully.');
    }

    public function edit(AcademicSession $academicSession)
    {
        return view('school.academics.academic-sessions.edit', compact('academicSession'));
    }

    public function update(Request $request, AcademicSession $academicSession, AcademicYearService $years)
    {
        $schoolId = auth()->user()->school_id;

        $request->validate([
            'name' => 'required|string|max:255|unique:academic_sessions,name,' . $academicSession->id . ',id,school_id,' . $schoolId,
            'start_date' => 'nullable|date',
            'end_date' => 'nullable|date|after:start_date',
            'status' => 'nullable|in:draft,upcoming,active,archived',
        ]);

        $wantsCurrent = $request->has('is_current');

        // Guard the invariant: never let the only current session be unset. Switching
        // is done by marking another session current, not by unchecking this one.
        if (! $wantsCurrent && $academicSession->is_current) {
            return redirect()->route('school.academic-sessions.index')
                ->with('error', 'A current session is always required. To switch, mark another session as current instead of unchecking this one.');
        }

        if ($overlap = $this->overlap($schoolId, $request->start_date, $request->end_date, $academicSession->id)) {
            return back()->withInput()->with('error', $overlap);
        }

        [$code, $short] = AcademicSession::deriveCodeAndShort($request->name, $request->start_date, $request->end_date);

        $academicSession->update([
            'name' => $request->name,
            'start_date' => $request->start_date ?: null,
            'end_date' => $request->end_date ?: null,
            'code' => $code,
            'short_label' => $short,
            // The current session is by definition the active one.
            'status' => $wantsCurrent
                ? AcademicSession::STATUS_ACTIVE
                : ($request->status ?: $academicSession->status),
        ]);

        if ($wantsCurrent) {
            $years->setCurrent($academicSession);
        }

        return redirect()->route('school.academic-sessions.index')->with('success', 'Academic Session updated successfully.');
    }

    /**
     * Dedicated "Set as Current" action — the safe, single-purpose switch.
     */
    public function setCurrent(AcademicSession $academicSession, AcademicYearService $years)
    {
        // Making a session current implies it is the active year.
        if ($academicSession->status !== AcademicSession::STATUS_ACTIVE) {
            $academicSession->update(['status' => AcademicSession::STATUS_ACTIVE]);
        }

        $years->setCurrent($academicSession);

        return redirect()->route('school.academic-sessions.index')
            ->with('success', "\"{$academicSession->name}\" is now the current session.");
    }

    /**
     * Archive a finished session (status only — history is preserved).
     */
    public function archive(AcademicSession $academicSession)
    {
        if ($academicSession->is_current) {
            return redirect()->route('school.academic-sessions.index')
                ->with('error', 'You cannot archive the current session. Make another session current first.');
        }

        $academicSession->update(['status' => AcademicSession::STATUS_ARCHIVED]);

        return redirect()->route('school.academic-sessions.index')
            ->with('success', "\"{$academicSession->name}\" has been archived.");
    }

    public function destroy(AcademicSession $academicSession)
    {
        // Prevent deleting the current session
        if ($academicSession->is_current) {
            return redirect()->route('school.academic-sessions.index')->with('error', 'Cannot delete the current academic session.');
        }

        // Prevent deleting if ANY student records are linked to this session — including
        // promoted/graduated/left history rows — so we never orphan student_session data.
        $studentCount = $academicSession->students()->count();
        if ($studentCount > 0) {
            return redirect()->route('school.academic-sessions.index')
                ->with('error', "Cannot delete this session — {$studentCount} student record(s) are linked to it (including promoted/past enrolments). Please transfer or remove them first.");
        }

        $academicSession->delete();
        return redirect()->route('school.academic-sessions.index')->with('success', 'Academic Session deleted successfully.');
    }

    /**
     * Returns an error message if the given range overlaps another session for
     * the school, or null when there's no conflict (or dates are incomplete).
     */
    private function overlap(int $schoolId, $start, $end, ?int $exceptId = null): ?string
    {
        if (! $start || ! $end) {
            return null;
        }

        $clash = AcademicSession::where('school_id', $schoolId)
            ->when($exceptId, fn ($q) => $q->where('id', '!=', $exceptId))
            ->whereNotNull('start_date')
            ->whereNotNull('end_date')
            ->whereDate('start_date', '<=', $end)
            ->whereDate('end_date', '>=', $start)
            ->first();

        return $clash
            ? "These dates overlap an existing session (\"{$clash->name}\": {$clash->start_date->toDateString()} → {$clash->end_date->toDateString()}). Please adjust the dates."
            : null;
    }
}
