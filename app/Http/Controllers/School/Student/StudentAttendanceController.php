<?php

namespace App\Http\Controllers\School\Student;

use App\Http\Controllers\Controller;
use App\Models\AcademicSession;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\StudentAttendance;
use Illuminate\Http\Request;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

// Import Notification

class StudentAttendanceController extends Controller
{
    /**
     * Display the attendance marking form.
     * For teachers, this is restricted to their assigned classes.
     */
    public function index(Request $request)
    {
        $user = Auth::user();
        $students = collect();
        $attendances = collect();

        $selectedClass = $request->class_id;
        $selectedSection = $request->section_id;
        $selectedDate = $request->filled('date') ? Carbon::parse($request->date) : Carbon::today();

        // Start building the query for the "Class" dropdown
        $classesQuery = SchoolClass::orderedByLevel();

        // === RESTRICTION LOGIC FOR TEACHERS ===
        if ($user->user_type === 'teacher' && $user->staff) {
            // Use the helper method from the Staff model to get the teacher's assigned classes
            $teacherClassIds = $user->staff->getAllottedClassIds();
            $classesQuery->whereIn('id', $teacherClassIds);
        }
        // === END OF RESTRICTION LOGIC ===

        $classes = $classesQuery->get();
        $sectionDenied = null;

        if ($request->filled('class_id') && $request->filled('section_id')) {
            // === SECURITY CHECK FOR TEACHERS ===
            // Verify that the teacher is authorized to view attendance for this specific section.
            if ($user->user_type === 'teacher' && $user->staff) {
                $teacherSectionIds = $user->staff->getAllottedSectionIds();
                if (!$teacherSectionIds->contains($request->section_id)) {
                    // The dropdown no longer offers other people's sections, so
                    // reaching here means a stale bookmark or a hand-edited URL.
                    // Explain it on the page instead of throwing up a black 403
                    // screen — the roster below is simply not loaded. The save
                    // and clear paths still hard-abort.
                    $sectionDenied = 'You can only mark attendance for the '
                        . terms('section', lower: true) . ' assigned to you.';
                    $selectedSection = null;
                }
            }
            // === END OF SECURITY CHECK ===
        }

        if (!$sectionDenied && $request->filled('class_id') && $request->filled('section_id')) {
            $currentSession = app(\App\Services\Academic\AcademicYearService::class)->current($user->school_id);
            $enr = Student::ENROLLMENT_ALIAS;

            // Taking TODAY's attendance is a roster job — a student who has left should
            // not appear on the sheet. But reading a CLOSED year's attendance is a
            // register job: that year's sheet had the leavers and the passed-out batch
            // on it, and an old sheet that quietly omits them is a false record.
            $students = (\App\Support\AcademicContext::isHistorical()
                    ? Student::onRegister($currentSession->id)
                    : Student::onRoster($currentSession->id))
                ->where("{$enr}.school_class_id", $request->class_id)
                ->where("{$enr}.section_id", $request->section_id)
                ->orderByRaw('CAST(students.roll_no AS UNSIGNED), students.roll_no')
                ->get();

            // Get existing attendance records for the selected criteria (full records)
            $attendances = StudentAttendance::where('school_class_id', $request->class_id)
                ->where('section_id', $request->section_id)
                ->whereDate('attendance_date', $selectedDate)
                ->get()
                ->keyBy('student_id');
        }

        return view('school.student.attendance.index', compact('classes', 'students', 'attendances', 'selectedClass', 'selectedSection', 'selectedDate', 'sectionDenied'));
    }

    /**
     * Store the attendance records.
     * For teachers, this action is restricted to their assigned sections.
     */
    public function store(Request $request)
    {
        $request->validate([
            'class_id' => 'required|exists:school_classes,id',
            'section_id' => 'required|exists:sections,id',
            'date' => 'required|date',
            'attendance' => 'required|array',
        ]);

        $user = Auth::user();
        $sectionId = $request->section_id;

        // === SECURITY CHECK FOR TEACHERS ===
        // Before saving, verify the teacher has permission to submit attendance for this section.
        if ($user->user_type === 'teacher' && $user->staff) {
            $teacherSectionIds = $user->staff->getAllottedSectionIds();
            if (!$teacherSectionIds->contains($sectionId)) {
                // If the section being submitted to is not in the teacher's list, deny the save operation.
                abort(403, 'You are not authorized to save attendance for this section.');
            }
        }
        // === END OF SECURITY CHECK ===

        $date     = Carbon::parse($request->date)->format('Y-m-d');
        $schoolId = $user->school_id;

        // C-3 FIX: Validate all submitted student IDs belong to this school + section
        $validStudentIds = Student::where('school_id', $schoolId)
            ->whereHas(
                'sessions',
                fn($q) => $q
                    ->where('school_class_id', $request->class_id)
                    ->where('section_id', $request->section_id)
            )->pluck('id')->toArray();

        $submittedIds = array_keys($request->attendance);
        $invalidIds   = array_diff($submittedIds, $validStudentIds);
        if (!empty($invalidIds)) {
            abort(403, 'Invalid student IDs in attendance submission.');
        }

        // P3 OPTIMIZATION: Pre-fetch all existing attendance records for this criteria to avoid N+1 in loop
        $existingAttendances = StudentAttendance::where('school_class_id', $request->class_id)
            ->where('section_id', $request->section_id)
            ->whereDate('attendance_date', $date)
            ->get()
            ->keyBy('student_id');

        // P3 FIX: Collect newly-absent student IDs for batch notification after the transaction
        $newlyAbsentStudentIds = [];

        DB::transaction(function () use ($request, $date, $schoolId, $existingAttendances, &$newlyAbsentStudentIds) {
            foreach ($request->attendance as $studentId => $status) {

                $existingRecord = $existingAttendances->get($studentId);

                StudentAttendance::updateOrCreate(
                    [
                        'student_id' => $studentId,
                        'attendance_date' => $date,
                    ],
                    [
                        'school_id' => $schoolId,
                        'school_class_id' => $request->class_id,
                        'section_id' => $request->section_id,
                        'status' => $status,
                        'method' => 'manual',
                        'remarks' => $request->remarks[$studentId] ?? null,
                    ]
                );

                // Track newly absent students for batch notification
                if ($status === 'Absent' && (!$existingRecord || $existingRecord->status !== 'Absent')) {
                    $newlyAbsentStudentIds[] = $studentId;
                }
            }
        });

        // TODO: Trigger batch notifications for $newlyAbsentStudentIds if configured

        return redirect()->back()->with('success', 'Attendance saved successfully!');
    }

    /**
     * Clear / reset all attendance for a class + section on a given date.
     * Deletes the records so the day returns to the "not taken" state.
     */
    public function clear(Request $request)
    {
        $request->validate([
            'class_id' => 'required|exists:school_classes,id',
            'section_id' => 'required|exists:sections,id',
            'date' => 'required|date',
        ]);

        $user = Auth::user();

        // === SECURITY CHECK FOR TEACHERS ===
        // Teachers may only clear attendance for sections they are assigned to.
        if ($user->user_type === 'teacher' && $user->staff) {
            $teacherSectionIds = $user->staff->getAllottedSectionIds();
            if (!$teacherSectionIds->contains($request->section_id)) {
                abort(403, 'You are not authorized to clear attendance for this section.');
            }
        }
        // === END OF SECURITY CHECK ===

        $date = Carbon::parse($request->date)->format('Y-m-d');

        $deleted = StudentAttendance::where('school_class_id', $request->class_id)
            ->where('section_id', $request->section_id)
            ->whereDate('attendance_date', $date)
            ->delete();

        if ($deleted) {
            return redirect()->back()->with('success', "Attendance cleared for {$deleted} student(s). The day is now unmarked.");
        }

        return redirect()->back()->with('error', 'No attendance records found for that day.');
    }
}
