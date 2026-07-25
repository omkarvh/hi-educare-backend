<?php

namespace App\Http\Controllers\Api\V1\Staff;

use App\Http\Controllers\Controller;
use App\Models\AcademicSession;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\Student;
use App\Models\StudentAttendance;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;

class StudentAttendanceReportController extends Controller
{
    /**
     * Enforce strict staff scope for attendance reports.
     */
    private function authorizeSectionAccess(Request $request, int $sectionId): void
    {
        $user = $request->user();

        if ($user && $user->user_type === 'teacher' && $user->staff) {
            $teacherSectionIds = $user->staff->getAllottedSectionIds();
            if (!$teacherSectionIds->contains($sectionId)) {
                abort(403, 'You are not authorized to view reports for this section.');
            }
        }
    }

    /**
     * Helper to get students for a class and section.
     */
    private function getStudentsForClassSection(int $schoolId, int $classId, int $sectionId)
    {
        $currentSession = AcademicSession::where('school_id', $schoolId)
            ->where('is_current', true)
            ->firstOrFail();

        return Student::where('school_id', $schoolId)
            ->where('status', 'active')
            ->whereHas('sessions', function ($query) use ($classId, $sectionId, $currentSession) {
                $query->where('school_class_id', $classId)
                      ->where('section_id', $sectionId)
                      ->where('academic_session_id', $currentSession->id);
            })
            ->with(['sessions.schoolClass', 'sessions.section'])
            ->orderByRaw('CAST(roll_no AS UNSIGNED), roll_no')
            ->get();
    }

    /**
     * Fetch the JSON monthly register data.
     */
    public function index(Request $request)
    {
        $request->validate([
            'class_id' => 'required|integer',
            'section_id' => 'required|integer',
            'month' => 'required|integer|between:1,12',
            'year' => 'required|integer',
        ]);

        $this->authorizeSectionAccess($request, $request->integer('section_id'));

        $month = $request->integer('month');
        $year = $request->integer('year');
        $schoolId = $request->user()->school_id;
        
        $students = $this->getStudentsForClassSection($schoolId, $request->class_id, $request->section_id);

        $startDate = Carbon::create($year, $month, 1)->startOfDay();
        $endDate = $startDate->copy()->endOfMonth();

        $attendances = StudentAttendance::whereIn('student_id', $students->pluck('id'))
            ->whereBetween('attendance_date', [$startDate, $endDate])
            ->get()
            ->groupBy('student_id')
            ->map(fn($r) => $r->keyBy(fn($i) => $i->attendance_date->format('Y-m-d')));

        $dateHeaders = CarbonPeriod::create($startDate, $endDate);

        $attendanceData = $students->map(function ($student) use ($attendances, $dateHeaders) {
            $studentRecords = $attendances->get($student->id, collect());
            $summary = ['P' => 0, 'A' => 0, 'L' => 0, 'H' => 0];
            $dailyData = collect($dateHeaders)->mapWithKeys(function ($date) use ($studentRecords, &$summary) {
                $record = $studentRecords->get($date->format('Y-m-d'));
                $char = $record ? strtoupper(substr($record->status, 0, 1)) : '-';
                if (array_key_exists($char, $summary)) {
                    $summary[$char]++;
                }
                return [$date->format('Y-m-d') => $char];
            });
            return [
                'student_id' => $student->id,
                'student_name' => trim($student->first_name . ' ' . $student->last_name),
                'roll_no' => $student->roll_no,
                'admission_no' => $student->admission_no,
                'daily_records' => $dailyData,
                'summary' => $summary
            ];
        });

        // Format dates for columns
        $formattedDateHeaders = collect($dateHeaders)->map(function ($date) {
            return $date->format('Y-m-d');
        });

        return response()->json([
            'data' => [
                'attendance_data' => $attendanceData,
                'date_headers' => $formattedDateHeaders,
                'month_name' => Carbon::create()->month($month)->format('F'),
                'year' => $year,
            ]
        ]);
    }

    /**
     * Download the PDF report securely via Sanctum token.
     */
    public function exportPdf(Request $request)
    {
        $request->validate([
            'class_id' => 'required|integer',
            'section_id' => 'required|integer',
            'month' => 'required|integer|between:1,12',
            'year' => 'required|integer',
        ]);

        $this->authorizeSectionAccess($request, $request->integer('section_id'));

        $schoolId = $request->user()->school_id;
        $classId = $request->integer('class_id');
        $sectionId = $request->integer('section_id');
        $month = $request->integer('month');
        $year = $request->integer('year');

        $students = $this->getStudentsForClassSection($schoolId, $classId, $sectionId);

        $startDate = Carbon::create($year, $month, 1)->startOfDay();
        $endDate = $startDate->copy()->endOfMonth();

        $attendances = StudentAttendance::whereIn('student_id', $students->pluck('id'))
            ->whereBetween('attendance_date', [$startDate, $endDate])
            ->get()
            ->groupBy('student_id')
            ->map(fn($r) => $r->keyBy(fn($i) => $i->attendance_date->format('Y-m-d')));

        $dateHeaders = CarbonPeriod::create($startDate, $endDate);

        $attendanceData = $students->map(function ($student) use ($attendances, $dateHeaders) {
            $studentRecords = $attendances->get($student->id, collect());
            $summary = ['P' => 0, 'A' => 0, 'L' => 0, 'H' => 0];
            $dailyData = collect($dateHeaders)->mapWithKeys(function ($date) use ($studentRecords, &$summary) {
                $record = $studentRecords->get($date->format('Y-m-d'));
                $char = $record ? strtoupper(substr($record->status, 0, 1)) : '-';
                if (array_key_exists($char, $summary)) {
                    $summary[$char]++;
                }
                return [$date->format('Y-m-d') => $char];
            });
            return (object)[
                'student' => $student,
                'daily_records' => $dailyData,
                'summary' => $summary
            ];
        });

        // Need standard object format for the PDF template to use.
        $reportData = [
            'attendanceData' => $attendanceData,
            'dateHeaders' => $dateHeaders
        ];

        $className = SchoolClass::find($classId)?->name ?? 'N/A';
        $sectionName = Section::find($sectionId)?->name ?? 'N/A';

        $pdfView = 'school.reports.exports.attendance_monthlyregister_pdf';
        
        if (!view()->exists($pdfView)) {
            abort(404, 'PDF template not found.');
        }

        $school = \App\Models\School::find($schoolId);
        $schoolName = $school ? $school->name : 'N/A';

        $dataForPdf = [
            'reportData' => $reportData,
            'className' => $className,
            'sectionName' => $sectionName,
            'monthName' => Carbon::create()->month($month)->format('F'),
            'year' => $year,
            'schoolName' => $schoolName,
        ];

        $pdf = Pdf::loadView($pdfView, $dataForPdf)
            ->setPaper('a4', 'landscape');

        $fileName = "student_attendance_monthly_register_" . now()->format('Y-m-d') . ".pdf";

        return response($pdf->output(), 200)
            ->header('Content-Type', 'application/pdf');
    }
}
