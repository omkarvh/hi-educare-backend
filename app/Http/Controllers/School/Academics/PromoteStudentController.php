<?php

namespace App\Http\Controllers\School\Academics;

use App\Http\Controllers\Controller;
use App\Models\AcademicSession;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\Student;
use App\Models\StudentSession;
use App\Services\Student\StudentLifecycleException;
use App\Services\Student\StudentLifecycleService;
use App\Services\StudentNumberService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class PromoteStudentController extends Controller
{
    public function index(Request $request)
    {
        $classes = SchoolClass::orderedByLevel()->get();
        $contextSessionId = \App\Support\AcademicContext::getSessionId();
        $currentSession = $contextSessionId 
            ? AcademicSession::find($contextSessionId) 
            : AcademicSession::where('is_current', true)->first();
            
        $sessions = AcademicSession::where('id', '!=', $currentSession ? $currentSession->id : 0)->get();
        $students = collect();

        if (!$currentSession) {
            return view('school.academics.promote.index', compact('classes', 'sessions', 'students', 'currentSession'))
                ->with('error', 'No active academic session found. Please set a current session in the Academics module.');
        }

        if ($request->filled('class_id') && $request->filled('section_id')) {
            // Find students in this class/section for the current session (both active and already promoted)
            $students = Student::whereHas('sessions', function ($query) use ($request, $currentSession) {
                $query->where('academic_session_id', $currentSession->id)
                    ->where('school_class_id', $request->class_id)
                    ->where('section_id', $request->section_id)
                    ->where('status', 'active');
            })
            ->with(['sessions' => function ($q) use ($currentSession) {
                $q->where('academic_session_id', $currentSession->id);
            }])
            ->orderBy('first_name')
            ->get();
        }

        return view('school.academics.promote.index', compact('classes', 'sessions', 'students', 'currentSession'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'promote_to_session_id' => 'required|exists:academic_sessions,id',
            'promote_to_class_id' => 'required|exists:school_classes,id',
            'promote_to_section_id' => 'required|exists:sections,id',
            'student_ids' => 'required|array|min:1',
        ]);

        $contextSessionId = \App\Support\AcademicContext::getSessionId();
        $currentSession = $contextSessionId 
            ? AcademicSession::findOrFail($contextSessionId) 
            : AcademicSession::where('is_current', true)->firstOrFail();
            
        $targetSession = AcademicSession::findOrFail($request->promote_to_session_id);
        $targetClass = SchoolClass::findOrFail($request->promote_to_class_id);

        // SECURITY: Ensure all student IDs belong to the authenticated school.
        $studentIds = array_unique($request->student_ids);
        $ownedStudentCount = Student::whereIn('id', $studentIds)->count();

        if ($ownedStudentCount !== count($studentIds)) {
            abort(403, 'Unauthorized student ID detected in promotion request.');
        }

        // GUARD: Prevent promoting to the same session
        if ($request->promote_to_session_id == $currentSession->id) {
            return redirect()->back()
                ->with('error', 'Cannot promote students to the same session they are currently in.');
        }

        $promotedCount = 0;
        $skippedCount = 0;

        try {
            DB::transaction(function () use ($request, $currentSession, $studentIds, &$promotedCount, &$skippedCount) {
                foreach ($studentIds as $studentId) {

                    // Check if already promoted in this session
                    $currentEnrollment = StudentSession::where('student_id', $studentId)
                        ->where('academic_session_id', $currentSession->id)
                        ->first();

                    if (!$currentEnrollment || $currentEnrollment->status === 'promoted') {
                        $skippedCount++;
                        continue;
                    }

                    // Step 1: Mark current session as 'promoted'
                    $currentEnrollment->update(['status' => 'promoted']);

                    // Step 2: Create new enrollment in the target session
                    StudentSession::updateOrCreate(
                        [
                            'student_id'          => $studentId,
                            'academic_session_id' => $request->promote_to_session_id,
                        ],
                        [
                            'school_class_id' => $request->promote_to_class_id,
                            'section_id'      => $request->promote_to_section_id,
                            'status'          => 'active',
                        ]
                    );

                    $promotedCount++;
                }
            });

            $message = "<strong>{$promotedCount}</strong> student(s) promoted to <strong>{$targetSession->name} → {$targetClass->name}</strong>.";
            if ($skippedCount > 0) {
                $message .= " ({$skippedCount} already promoted — skipped.)";
            }

            return redirect()->route('school.promote-students.index', [
                'class_id' => $request->input('from_class_id', request('class_id')),
                'section_id' => $request->input('from_section_id', request('section_id')),
            ])->with('success', $message);

        } catch (\Throwable $e) {
            /** @var \App\Models\User $authUser */
            $authUser = auth()->user();
            Log::error('Student promotion failed', [
                'error'       => $e->getMessage(),
                'school_id'   => $authUser->school_id,
                'student_ids' => $studentIds,
            ]);

            return redirect()->back()
                ->with('error', 'Promotion failed due to a system error. No changes were saved. Please try again or contact support.');
        }
    }

    /**
     * Move students to a different class/section WITHIN the effective session.
     *
     * This is deliberately NOT a promotion. Promotion closes the year (enrollment
     * status → 'promoted') and opens a row in the next session. A mid-year move
     * has to EDIT the existing enrollment instead: `student_session` is unique on
     * (student_id, academic_session_id), so a same-session "promote" would just
     * overwrite the row it had marked 'promoted' — dropping the student off their
     * own year's roster. StudentLifecycleService::transfer() owns that transition.
     */
    public function transfer(Request $request, StudentLifecycleService $lifecycle, StudentNumberService $numbers)
    {
        $request->validate([
            'transfer_to_class_id'   => 'required|exists:school_classes,id',
            'transfer_to_section_id' => 'required|exists:sections,id',
            'student_ids'            => 'required|array|min:1',
            'roll_strategy'          => 'nullable|in:keep,reassign',
        ]);

        $currentSession = $this->effectiveSession();
        if (! $currentSession) {
            return redirect()->back()->with('error', 'No active academic session found.');
        }

        $targetClassId   = (int) $request->transfer_to_class_id;
        $targetSectionId = (int) $request->transfer_to_section_id;
        $studentIds      = array_values(array_unique($request->student_ids));

        // SECURITY: SchoolScope makes this count a tenancy check — any id that
        // belongs to another school simply will not come back.
        $students = Student::whereIn('id', $studentIds)->get();
        if ($students->count() !== count($studentIds)) {
            abort(403, 'Unauthorized student ID detected in transfer request.');
        }

        $targetClass   = SchoolClass::find($targetClassId);
        $targetSection = Section::find($targetSectionId);
        if (! $targetClass || ! $targetSection || (int) $targetSection->school_class_id !== $targetClassId) {
            return redirect()->back()->with('error', 'The selected destination class/section is not valid.');
        }

        $movedIds = [];
        $skipped  = 0;

        try {
            DB::transaction(function () use ($request, $students, $currentSession, $targetClassId, $targetSectionId, $lifecycle, $numbers, &$movedIds, &$skipped) {
                foreach ($students as $student) {
                    $enrollment = $student->sessions()
                        ->where('academic_session_id', $currentSession->id)
                        ->first();

                    // Already sitting in the destination, or no longer an active
                    // enrollment (promoted out / left) — nothing to move.
                    $alreadyThere = $enrollment
                        && (int) $enrollment->school_class_id === $targetClassId
                        && (int) $enrollment->section_id === $targetSectionId;

                    // A suspended person keeps their enrollment but cannot be moved;
                    // skip rather than let the service abort the whole batch.
                    if ($alreadyThere
                        || ! $enrollment
                        || $enrollment->status !== StudentSession::STATUS_ACTIVE
                        || $student->status !== Student::STATUS_ACTIVE) {
                        $skipped++;
                        continue;
                    }

                    $lifecycle->transfer($student, $targetClassId, $targetSectionId);
                    $movedIds[] = $student->id;
                }

                if ($movedIds !== [] && $request->input('roll_strategy') === 'reassign') {
                    $this->reassignRollNumbers($numbers, $movedIds, $currentSession->id, $targetClassId, $targetSectionId);
                }
            });
        } catch (StudentLifecycleException $e) {
            return redirect()->back()->with('error', 'Transfer stopped: ' . $e->getMessage() . ' No students were moved.');
        } catch (\Throwable $e) {
            /** @var \App\Models\User $authUser */
            $authUser = Auth::user();
            Log::error('Student transfer failed', [
                'error'       => $e->getMessage(),
                'school_id'   => $authUser->school_id,
                'student_ids' => $studentIds,
            ]);

            return redirect()->back()
                ->with('error', 'Transfer failed due to a system error. No changes were saved. Please try again or contact support.');
        }

        $moved   = count($movedIds);
        $message = "{$moved} student(s) transferred to {$targetClass->name} — {$targetSection->name} (same session: {$currentSession->name}).";
        if ($skipped > 0) {
            $message .= " {$skipped} skipped (already there, or no active enrollment this session).";
        }

        return redirect()->route('school.promote-students.index', [
            'class_id'   => $request->input('from_class_id'),
            'section_id' => $request->input('from_section_id'),
            'mode'       => 'transfer',
        ])->with($moved > 0 ? 'success' : 'error', $moved > 0 ? $message : 'No students were transferred. ' . $message);
    }

    /**
     * Roll-number collision preflight for the transfer confirmation dialog.
     *
     * `roll_no` lives on `students`, not on the enrollment — so a student keeps
     * their number when they change section and can land on top of someone
     * already using it. We surface that instead of silently renumbering.
     */
    public function transferPreflight(Request $request)
    {
        $request->validate([
            'transfer_to_class_id'   => 'required|exists:school_classes,id',
            'transfer_to_section_id' => 'required|exists:sections,id',
            'student_ids'            => 'required|array|min:1',
        ]);

        $currentSession = $this->effectiveSession();
        if (! $currentSession) {
            return response()->json(['collisions' => [], 'movable' => 0, 'skipped' => 0]);
        }

        $targetClassId   = (int) $request->transfer_to_class_id;
        $targetSectionId = (int) $request->transfer_to_section_id;
        $studentIds      = array_values(array_unique($request->student_ids));

        $movers = Student::whereIn('id', $studentIds)
            ->with(['sessions' => fn ($q) => $q->where('academic_session_id', $currentSession->id)])
            ->get();

        // Split into "actually moving" and "nothing to do".
        $moving = $movers->filter(function ($student) use ($currentSession, $targetClassId, $targetSectionId) {
            $enrollment = $student->sessions->firstWhere('academic_session_id', $currentSession->id);

            return $enrollment
                && $enrollment->status === StudentSession::STATUS_ACTIVE
                && $student->status === Student::STATUS_ACTIVE
                && ! ((int) $enrollment->school_class_id === $targetClassId && (int) $enrollment->section_id === $targetSectionId);
        });

        $occupied = $this->rollNumbersInSection($currentSession->id, $targetClassId, $targetSectionId, $moving->pluck('id')->all())
            ->filter(fn ($roll) => $roll !== null && $roll !== '')
            ->map(fn ($roll) => (string) $roll)
            ->values()
            ->all();

        $collisions = $moving
            ->filter(fn ($s) => $s->roll_no !== null && $s->roll_no !== '' && in_array((string) $s->roll_no, $occupied, true))
            ->map(fn ($s) => [
                'name'    => trim($s->first_name . ' ' . $s->last_name),
                'roll_no' => (string) $s->roll_no,
            ])
            ->values();

        return response()->json([
            'collisions' => $collisions,
            'movable'    => $moving->count(),
            'skipped'    => $movers->count() - $moving->count(),
        ]);
    }

    // ----------------------------------------------------------------- internals

    /** The session the admin is actually working in (pin first, then is_current). */
    private function effectiveSession(): ?AcademicSession
    {
        $contextSessionId = \App\Support\AcademicContext::getSessionId();

        return $contextSessionId
            ? AcademicSession::find($contextSessionId)
            : AcademicSession::where('is_current', true)->first();
    }

    /**
     * Roll numbers in use in a given class/section for a session, keyed by student
     * id. `$excludeStudentIds` drops the students being moved in, so the caller
     * compares against the people who were already there.
     *
     * @return \Illuminate\Support\Collection<int, string|null>
     */
    private function rollNumbersInSection(int $sessionId, int $classId, int $sectionId, array $excludeStudentIds = [])
    {
        return Student::whereHas('sessions', function ($q) use ($sessionId, $classId, $sectionId) {
                $q->where('academic_session_id', $sessionId)
                    ->where('school_class_id', $classId)
                    ->where('section_id', $sectionId);
            })
            ->when($excludeStudentIds !== [], fn ($q) => $q->whereNotIn('students.id', $excludeStudentIds))
            ->pluck('roll_no', 'id');
    }

    /**
     * Give the transferred students the next free roll number in their new
     * section — but only the ones that actually clash. Anyone whose number is
     * still unique keeps it.
     *
     * Called AFTER the enrollments have moved, so the movers are already counted
     * as part of the destination section.
     */
    private function reassignRollNumbers(StudentNumberService $numbers, array $movedIds, int $sessionId, int $classId, int $sectionId): void
    {
        $sitting = $this->rollNumbersInSection($sessionId, $classId, $sectionId, $movedIds);
        $taken   = $sitting->filter(fn ($r) => $r !== null && $r !== '')->map(fn ($r) => (string) $r)->values()->all();

        $movers = Student::whereIn('id', $movedIds)->get();
        $school = Auth::user()->school;
        $useConfig = $school && ! empty($school->roll_number_config);

        // Highest numeric suffix anywhere in the destination section — the
        // starting point when the school has no roll-number format configured.
        $maxNumeric = 0;
        foreach ($taken as $roll) {
            if (preg_match('/(\d+)$/', $roll, $m)) {
                $maxNumeric = max($maxNumeric, (int) $m[1]);
            }
        }
        foreach ($movers as $mover) {
            if ($mover->roll_no && preg_match('/(\d+)$/', (string) $mover->roll_no, $m)) {
                $maxNumeric = max($maxNumeric, (int) $m[1]);
            }
        }

        foreach ($movers as $mover) {
            $roll = (string) $mover->roll_no;
            if ($roll === '' || ! in_array($roll, $taken, true)) {
                $taken[] = $roll;   // keeps a unique number, but reserve it
                continue;
            }

            // generateRollNo re-reads the section each call, and we save below,
            // so consecutive movers get consecutive numbers.
            $newRoll = $useConfig
                ? $numbers->generateRollNo($school, $classId, $sectionId)
                : (string) (++$maxNumeric);

            while (in_array($newRoll, $taken, true)) {
                $newRoll = (string) (++$maxNumeric);
            }

            $mover->update(['roll_no' => $newRoll]);
            $taken[] = $newRoll;
        }
    }
}

