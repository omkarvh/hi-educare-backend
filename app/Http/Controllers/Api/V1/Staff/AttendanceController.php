<?php

namespace App\Http\Controllers\Api\V1\Staff;

use App\Http\Controllers\Controller;
use App\Models\AcademicSession;
use App\Models\Section;
use App\Models\Student;
use App\Models\StudentAttendance;
use Illuminate\Http\Request;
use App\Http\Resources\StudentResource;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB; // ✅ 1. IMPORT THE DB FACADE
use App\Http\Resources\StudentAttendanceResource;

// Import Notification

class AttendanceController extends Controller
{
    /**
     * Get the list of students for an attendance sheet, including attendance for a specific date.
     */
    /**
     * ✅ THE DEFINITIVE FIX
     * This method is rewritten to be more accurate and robust.
     */
    public function getStudentsForSection(Request $request, Section $section)
    {
        $user = $request->user();

        // === SECURITY CHECK FOR TEACHERS ===
        if ($user->user_type === 'teacher' && $user->staff) {
            $teacherSectionIds = $user->staff->getAllottedSectionIds();
            if (!$teacherSectionIds->contains($section->id)) {
                abort(403, 'You are not authorized to view attendance for this section.');
            }
        }
        // === END OF SECURITY CHECK ===

        $validated = $request->validate([
            'date' => 'required|date_format:Y-m-d',
        ]);
        $targetDate = $validated['date'];

        // Get the students currently enrolled in the section
        $currentSession = AcademicSession::where('is_current', true)
            ->where('school_id', $user->school_id)
            ->firstOrFail();

        // Roster — same rule as the web attendance screen. `status = active` alone
        // already excluded leavers (recordExit() moves the person and the enrolment
        // together), but whereOnRoster() also survives the two drifting apart.
        $students = Student::whereOnRoster($currentSession->id)
            ->whereHas('sessions', function ($query) use ($section, $currentSession) {
            $query->where('section_id', $section->id)
                ->where('school_class_id', $section->school_class_id)
                ->where('academic_session_id', $currentSession->id);
        })->orderByRaw('CAST(roll_no AS UNSIGNED), roll_no')->get();

        // Eager load the attendance for ONLY these students on the target date
        $students->load(['attendances' => function ($query) use ($targetDate) {
            $query->where('attendance_date', $targetDate);
        }]);

        // Use a Resource to format the data correctly for the app
        return StudentAttendanceResource::collection($students);
    }

    /**
     * Store the daily attendance for a section.
     */
    public function store(Request $request)
    {
        $request->validate([
            'section_id' => 'required|exists:sections,id',
            'date' => 'required|date_format:Y-m-d',
            'attendances' => 'required|array',
            'attendances.*.student_id' => 'required|exists:students,id',
            'attendances.*.status' => 'required|in:Present,Absent,Late,Half Day',
        ]);

        $user = $request->user();

        // === SECURITY CHECK FOR TEACHERS ===
        if ($user->user_type === 'teacher' && $user->staff) {
            $teacherSectionIds = $user->staff->getAllottedSectionIds();
            if (!$teacherSectionIds->contains($request->section_id)) {
                abort(403, 'You are not authorized to save attendance for this section.');
            }
        }
        // === END OF SECURITY CHECK ===

        $schoolId = $user->school_id;
        $classId = Section::find($request->section_id)->school_class_id;

        $date = Carbon::parse($request->date)->format('Y-m-d');

        // VALIDATION FIX: Ensure all submitted student IDs actually belong to this section.
        //
        // Must match the roster the GET above served, or the guard is theatre. Section
        // ids outlive the year they were made in, so without the session predicate this
        // accepted a student id from ANY cohort that ever sat in this section; without
        // the roster predicate it accepted children whose exit is already recorded.
        $currentSession = AcademicSession::where('school_id', $schoolId)
            ->where('is_current', true)
            ->firstOrFail();

        $validStudentIds = Student::where('school_id', $schoolId)
            ->whereOnRoster($currentSession->id)
            ->whereHas('sessions', fn($q) => $q
                ->where('academic_session_id', $currentSession->id)
                ->where('school_class_id', $classId)
                ->where('section_id', $request->section_id)
            )->pluck('id')->toArray();

        $submittedIds = array_column($request->attendances, 'student_id');
        $invalidIds = array_diff($submittedIds, $validStudentIds);
        if (!empty($invalidIds)) {
            abort(403, 'Invalid student IDs in attendance submission.');
        }

        // OPTIMIZATION: Pre-fetch to prevent N+1
        $existingAttendances = StudentAttendance::where('school_class_id', $classId)
            ->where('section_id', $request->section_id)
            ->whereDate('attendance_date', $date)
            ->get()
            ->keyBy('student_id');

        DB::transaction(function () use ($request, $schoolId, $classId, $date, $existingAttendances) {
            foreach ($request->attendances as $att) {
                // SKIP if any attendance record already exists for this student/date
                if ($existingAttendances->has($att['student_id'])) {
                    continue; 
                }

                StudentAttendance::create([
                    'school_id' => $schoolId,
                    'school_class_id' => $classId,
                    'section_id' => $request->section_id,
                    'student_id' => $att['student_id'],
                    'attendance_date' => $date,
                    'status' => $att['status'],
                    'method' => 'manual',
                    'remarks' => $att['remarks'] ?? '',
                ]);
            }
        });

        return response()->json(['message' => 'Attendance saved successfully.']);
    }
}
