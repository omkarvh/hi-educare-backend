<?php

namespace App\Http\Controllers\School\Reports;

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
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Log;

class AttendanceReportController extends Controller
{
    /**
     * Unified Student Attendance Report page.
     * Handles multiple report types (Register, Daily, Biometric Log).
     */
    public function student(Request $request)
    {
        $classes = SchoolClass::orderedByLevel()->get();
        $reportData = null;
        $reportType = $request->input('report_type', 'monthly_register'); // Default to register

        if ($request->has('filter')) {
            $dataGeneratorMethod = 'generate' . Str::studly($reportType) . 'Data';

            if (method_exists($this, $dataGeneratorMethod)) {
                $reportData = $this->{$dataGeneratorMethod}($request);
            }
        }

        return view('school.reports.attendance.student', [
            'classes' => $classes,
            'reportData' => $reportData,
            'reportType' => $reportType,
        ]);
    }

    /**
     * Handles exporting for all different student attendance report types.
     */
    public function exportStudent(Request $request)
    {
        try {
            $reportType = $request->input('report_type', 'monthly_register');
            $dataGeneratorMethod = 'generate' . Str::studly($reportType) . 'Data';

            if (!method_exists($this, $dataGeneratorMethod)) {
                return redirect()->back()->with('error', 'Invalid report type for export.');
            }

            $reportData = $this->{$dataGeneratorMethod}($request);
            
            $className = SchoolClass::find($request->input('class_id'))?->name ?? 'N/A';
            $sectionName = Section::find($request->input('section_id'))?->name ?? 'N/A';
            
            // Determine which PDF view to use
            $pdfView = 'school.reports.exports.attendance_' . str_replace('_', '', $reportType) . '_pdf';

            if (!view()->exists($pdfView)) {
                return redirect()->back()->with('error', 'PDF template for this report type not found.');
            }
            
            // Prepare data for the PDF
            $dataForPdf = [
                'reportData' => $reportData,
                'className' => $className,
                'sectionName' => $sectionName,
                'request' => $request,
            ];

            if ($reportType === 'monthly_register' || $reportType === 'single_student') {
                $dataForPdf['monthName'] = Carbon::create()->month((int)$request->input('month'))->format('F');
                $dataForPdf['year'] = $request->input('year');
            }
            
            $pdf = PDF::loadView($pdfView, $dataForPdf);
            return $pdf->download("student_attendance_{$reportType}_".now()->format('Y-m-d').".pdf");
        } catch (\Exception $e) {
            Log::error('Report: Failed to export student attendance PDF.', ['error' => $e->getMessage()]);
            return back()->with('error', 'Failed to generate the PDF report. Please try again.');
        }
    }
    
    /**
     * Attendance Submission Report (Class Teacher Taken Attendance or Not)
     */
    public function attendanceSubmissionReport(Request $request)
    {
        $reportData = null;

        if ($request->has('filter')) {
            $request->validate(['date' => 'required|date_format:m/d/Y']);
            $reportData = $this->getAttendanceSubmissionData($request);
        }

        return view('school.reports.attendance.attendance_submission_report', compact('reportData'));
    }

    public function exportAttendanceSubmissionReport(Request $request)
    {
        try {
            $request->validate(['date' => 'required|date_format:m/d/Y']);
            $reportData = $this->getAttendanceSubmissionData($request);
            $date = Carbon::createFromFormat('m/d/Y', $request->input('date'))->format('Y-m-d');

            $pdf = Pdf::loadView('school.reports.exports.attendance_submission_report_pdf', compact('reportData'));
            return $pdf->download('attendance-submission-report-' . $date . '.pdf');
        } catch (\Exception $e) {
            Log::error('Report: Failed to export attendance submission report PDF.', ['error' => $e->getMessage()]);
            return back()->with('error', 'Failed to generate the PDF report. Please try again.');
        }
    }

    private function getAttendanceSubmissionData(Request $request)
    {
        $date = Carbon::createFromFormat('m/d/Y', $request->input('date'))->format('Y-m-d');
        $schoolId = auth()->user()->school_id;

        // Get all active sections for the school
        $sections = Section::with([
                'schoolClass',
                'schoolClass.coordinator.user',
                'inCharge.user',
                'classTeacher.user',
            ])
            ->where('school_id', $schoolId)
            ->get();

        // Report rows follow the school's own class order, then section name.
        // This used to be ->sortBy('class_name') on the mapped rows, which is a
        // plain string sort: it put Class IX before Class V and dropped Nursery
        // and KG below Class XII. Ordering cannot be done in the query here
        // because the rows are built in PHP, so rank by position in
        // orderedByLevel(). See docs/class-ordering-consistency-plan.md.
        $classRank = \App\Models\SchoolClass::orderedByLevel()->pluck('id')->flip();
        $sections = $sections->sortBy(fn ($s) => [
            $classRank[$s->school_class_id] ?? PHP_INT_MAX,
            $s->name,
        ])->values();

        // Get all attendance records for the given date (just need class/section combos)
        $attendanceSubmittedSections = StudentAttendance::where('school_id', $schoolId)
            ->whereDate('attendance_date', $date)
            ->select('school_class_id', 'section_id')
            ->distinct()
            ->get();

        $submissionData = $sections->map(function ($section) use ($attendanceSubmittedSections) {
            $isSubmitted = $attendanceSubmittedSections->where('school_class_id', $section->school_class_id)
                ->where('section_id', $section->id)
                ->isNotEmpty();

            // Prefers the appointed section in-charge over whichever subject
            // teacher happened to sort first.
            $primaryTeacher = $section->primaryTeacher();

            return (object)[
                'class_name' => $section->schoolClass->name,
                'section_name' => $section->name,
                'teacher_name' => $primaryTeacher ? ($primaryTeacher->user->fullName ?? 'Unknown') : 'Not Assigned',
                'status' => $isSubmitted ? 'Submitted' : 'Pending',
            ];
        })->values();

        return [
            'submissions' => $submissionData,
            'date' => $request->input('date')
        ];
    }
    
    // --- PRIVATE DATA GENERATOR METHODS ---

    private function generateMonthlyRegisterData(Request $request): array
    {
        $request->validate(['month' => 'required', 'year' => 'required']);
        $month = (int) $request->input('month');
        $year = (int) $request->input('year');
        
        $students = $this->getStudentsForClassSection($request);
        
        $startDate = Carbon::create($year, $month, 1)->startOfDay();
        $endDate = $startDate->copy()->endOfMonth();

        $attendances = StudentAttendance::whereIn('student_id', $students->pluck('id'))
            ->whereBetween('attendance_date', [$startDate, $endDate])->get()
            ->groupBy('student_id')->map(fn($r) => $r->keyBy(fn($i) => $i->attendance_date->format('Y-m-d')));

        $dateHeaders = CarbonPeriod::create($startDate, $endDate);

        $attendanceData = $students->map(function ($student) use ($attendances, $dateHeaders) {
            $studentRecords = $attendances->get($student->id, collect());
            $summary = ['P' => 0, 'A' => 0, 'L' => 0, 'H' => 0];
            $dailyData = collect($dateHeaders)->mapWithKeys(function ($date) use ($studentRecords, &$summary) {
                $record = $studentRecords->get($date->format('Y-m-d'));
                $char = $record ? strtoupper(substr($record->status, 0, 1)) : '-';
                if (array_key_exists($char, $summary)) $summary[$char]++;
                return [$date->format('Y-m-d') => $char];
            });
            return (object)['student' => $student, 'daily_records' => $dailyData, 'summary' => $summary];
        });

        return ['attendanceData' => $attendanceData, 'dateHeaders' => $dateHeaders];
    }

    private function generateDailyReportData(Request $request): array
    {
        $request->validate(['date' => 'required|date_format:m/d/Y']);
        $date = Carbon::createFromFormat('m/d/Y', $request->input('date'))->format('Y-m-d');
        
        $students = $this->getStudentsForClassSection($request);
        $studentIds = $students->pluck('id');

        // Get attendance for only the specified day
        $attendances = StudentAttendance::whereIn('student_id', $studentIds)
            ->whereDate('attendance_date', $date)
            ->get()->keyBy('student_id');

        // Map all students to show their status for that day, or 'Absent' if no record found
        $dailyData = $students->map(function($student) use ($attendances) {
            return (object)[
                'student' => $student,
                'status' => $attendances->get($student->id)->status ?? 'Absent', // Assume absent if no punch
                'remarks' => $attendances->get($student->id)->remarks ?? 'No Record',
            ];
        });
        
        return ['dailyData' => $dailyData];
    }
    
    private function generatePunchLogData(Request $request): array
    {
        $request->validate(['date' => 'required|date_format:m/d/Y']);
        $date = Carbon::createFromFormat('m/d/Y', $request->input('date'))->format('Y-m-d');
        
        $students = $this->getStudentsForClassSection($request);
        $studentIds = $students->pluck('id');

        // Get attendance for only the specified day
        $attendances = StudentAttendance::whereIn('student_id', $studentIds)
            ->whereDate('attendance_date', $date)
            ->get()->keyBy('student_id');

        // Map all students
        $logData = $students->map(function($student) use ($attendances) {
            $att = $attendances->get($student->id);
            
            $duration = null;
            if ($att && $att->punch_in_time && $att->punch_out_time) {
                $duration = $att->punch_in_time->diff($att->punch_out_time)->format('%H:%I:%S');
            }

            return (object)[
                'student' => $student,
                'status' => $att->status ?? 'Absent',
                'method' => $att->method ?? 'N/A',
                'punch_in' => $att->punch_in_time ?? null,
                'punch_out' => $att->punch_out_time ?? null,
                'duration' => $duration,
                'remarks' => $att->remarks ?? 'No Record',
            ];
        });
        
        return ['logData' => $logData];
    }

    private function generateBiometricLogData(Request $request): array
    {
        $request->validate(['date_range' => 'required|string']);

        $dates = explode(' - ', $request->date_range);
        $startDate = Carbon::createFromFormat('m/d/Y', $dates[0])->startOfDay();
        $endDate = Carbon::createFromFormat('m/d/Y', $dates[1])->endOfDay();

        $logData = StudentAttendance::query()
            ->with(['student', 'class', 'section'])
            ->where('school_id', auth()->user()->school_id)
            ->where('school_class_id', $request->input('class_id'))
            ->where('section_id', $request->input('section_id'))
            ->where('method', 'biometric') // The key filter
            ->whereBetween('attendance_date', [$startDate, $endDate])
            ->latest('attendance_date')
            ->get();
            
        return ['logData' => $logData];
    }

    private function getStudentsForClassSection(Request $request): \Illuminate\Database\Eloquent\Collection
    {
        $enr = Student::ENROLLMENT_ALIAS;

        // Everyone on that section's register for the session being viewed. An old
        // year's attendance report has to list the students who were actually there,
        // not the handful who happen to still be on the roll today.
        return Student::onRegister()
            ->withoutExited()
            ->where('students.school_id', auth()->user()->school_id)
            ->where("{$enr}.school_class_id", $request->input('class_id'))
            ->where("{$enr}.section_id", $request->input('section_id'))
            ->with(['sessions.schoolClass', 'sessions.section'])
            ->orderByRaw('CAST(students.roll_no AS UNSIGNED), students.roll_no')
            ->get();
    }

    /**
     * AJAX endpoint to fetch students for a class/section.
     */
    public function getStudentsList(Request $request)
    {
        $enr = Student::ENROLLMENT_ALIAS;

        $students = Student::onRegister()
            ->withoutExited()
            ->where('students.school_id', auth()->user()->school_id)
            ->where("{$enr}.school_class_id", $request->input('class_id'))
            ->where("{$enr}.section_id", $request->input('section_id'))
            ->orderBy('students.first_name', 'asc')
            ->get(['students.id', 'students.first_name', 'students.last_name', 'students.roll_no']);

        return response()->json($students);
    }

    private function generateSingleStudentData(Request $request): array
    {
        $request->validate([
            'student_id' => 'required|exists:students,id',
            'month' => 'required',
            'year' => 'required'
        ]);

        $studentId = $request->input('student_id');
        $month = (int) $request->input('month');
        $year = (int) $request->input('year');

        $student = Student::with(['sessions.schoolClass', 'sessions.section'])->findOrFail($studentId);
        
        $startDate = Carbon::create($year, $month, 1)->startOfDay();
        $endDate = $startDate->copy()->endOfMonth();

        $attendances = StudentAttendance::where('student_id', $studentId)
            ->whereBetween('attendance_date', [$startDate, $endDate])
            ->get()
            ->keyBy(fn($i) => $i->attendance_date->format('Y-m-d'));

        $dateHeaders = CarbonPeriod::create($startDate, $endDate);
        
        $summary = ['Present' => 0, 'Absent' => 0, 'Late' => 0, 'Half Day' => 0, 'Holiday' => 0];
        $dailyData = collect($dateHeaders)->map(function ($date) use ($attendances, &$summary) {
            $record = $attendances->get($date->format('Y-m-d'));
            if ($record) {
                if (isset($summary[$record->status])) $summary[$record->status]++;
                
                $duration = null;
                if ($record->punch_in_time && $record->punch_out_time) {
                    $duration = $record->punch_in_time->diff($record->punch_out_time)->format('%H:%I:%S');
                }

                return (object)[
                    'date' => $date,
                    'status' => $record->status,
                    'punch_in' => $record->punch_in_time,
                    'punch_out' => $record->punch_out_time,
                    'duration' => $duration,
                    'remarks' => $record->remarks
                ];
            }
            return (object)[
                'date' => $date,
                'status' => '-',
                'punch_in' => null,
                'punch_out' => null,
                'duration' => null,
                'remarks' => ''
            ];
        });

        return [
            'student' => $student,
            'dailyData' => $dailyData,
            'summary' => $summary,
            'monthName' => $startDate->format('F'),
            'year' => $year
        ];
    }
}
