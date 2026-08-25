<?php

namespace App\Http\Controllers\School;

use App\Http\Controllers\Controller;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\StudentAttendance;
use App\Models\Student;
use App\Models\AcademicSession;
use Illuminate\Http\Request;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Carbon\CarbonPeriod;

class ReportController extends Controller
{
    public function index()
    {
        return view('school.reports.index');
    }

    /**
     * The new, unified Student Attendance Report page.
     * It handles both Register view and Log view.
     */
    public function studentAttendance(Request $request)
    {
        $classes = SchoolClass::orderedByLevel()->get();
        $reportData = null;
        $reportType = $request->input('report_type', 'register'); // Default to register view

        if ($request->has('filter')) {
            $request->validate([
                'class_id' => 'required|exists:school_classes,id',
                'section_id' => 'required|exists:sections,id',
                'month' => 'required|integer|between:1,12',
                'year' => 'required|integer|min:2020|max:2050',
            ]);
            
            // Generate the data based on the requested view type
            if ($reportType === 'register') {
                $reportData = $this->generateAttendanceRegisterData($request);
            } else {
                $reportData = $this->generateAttendanceLogData($request);
            }
        }

        return view('school.reports.student_attendance', [
            'classes' => $classes,
            'reportData' => $reportData,
            'reportType' => $reportType,
        ]);
    }

    /**
     * NEW: Private method for generating the traditional REGISTER/MATRIX data.
     */
    private function generateAttendanceRegisterData(Request $request): array
    {
        $month = (int)$request->input('month');
        $year = (int)$request->input('year');
        $classId = $request->input('class_id');
        $sectionId = $request->input('section_id');

        // The section's register for the session being viewed. A monthly attendance
        // sheet for an old month must list the students who were sitting in that room
        // that month — by now they have all moved on.
        $enr = Student::ENROLLMENT_ALIAS;

        $students = Student::onRegister()
            ->withoutExited()
            ->where("{$enr}.school_class_id", $classId)
            ->where("{$enr}.section_id", $sectionId)
            ->orderByRaw('CAST(students.roll_no AS UNSIGNED), students.roll_no')
            ->get();
        
        $startDate = Carbon::create($year, $month, 1)->startOfDay();
        $endDate = $startDate->copy()->endOfMonth();

        $attendances = StudentAttendance::whereIn('student_id', $students->pluck('id'))
            ->whereBetween('attendance_date', [$startDate, $endDate])
            ->get()
            ->groupBy('student_id')
            ->map(fn($records) => $records->keyBy(fn($rec) => $rec->attendance_date->format('Y-m-d')));

        $dateHeaders = CarbonPeriod::create($startDate, $endDate);

        $attendanceData = $students->map(function ($student) use ($attendances, $dateHeaders) {
            $studentAttendances = $attendances->get($student->id, collect());
            $summary = ['P' => 0, 'A' => 0, 'L' => 0, 'H' => 0];
            
            $dailyData = collect($dateHeaders)->mapWithKeys(function ($date) use ($studentAttendances, &$summary) {
                $record = $studentAttendances->get($date->format('Y-m-d'));
                $statusChar = $record ? strtoupper(substr($record->status, 0, 1)) : '-';
                if (array_key_exists($statusChar, $summary)) $summary[$statusChar]++;
                return [$date->format('Y-m-d') => $statusChar];
            });

            return (object)['student' => $student, 'daily_records' => $dailyData, 'summary' => $summary];
        });

        return ['attendanceData' => $attendanceData, 'dateHeaders' => $dateHeaders];
    }

    /**
     * NEW: Private method for generating the simple LOG/LIST data.
     */
    private function generateAttendanceLogData(Request $request): array
    {
        $month = (int)$request->input('month');
        $year = (int)$request->input('year');

        $startDate = Carbon::create($year, $month, 1)->startOfDay();
        $endDate = $startDate->copy()->endOfMonth();

        $attendances = StudentAttendance::query()
            ->with(['student', 'class', 'section'])
            ->where('school_id', auth()->user()->school_id)
            ->where('school_class_id', $request->input('class_id'))
            ->where('section_id', $request->input('section_id'))
            ->whereBetween('attendance_date', [$startDate, $endDate])
            ->latest('attendance_date')
            ->get();

        return ['attendances' => $attendances];
    }
}
