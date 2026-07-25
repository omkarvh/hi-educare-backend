<?php

namespace App\Http\Controllers\School\Student;

use App\Http\Controllers\Controller;
use App\Models\AcademicSession;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\StudentAttendance;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Auth;

class BulkStudentAttendanceController extends Controller
{
    /**
     * Show the bulk upload form.
     */
    public function create()
    {
        return view('school.student.attendance.bulk_upload');
    }

    /**
     * Process the uploaded CSV file.
     */
    public function store(Request $request)
    {
        $request->validate([
            'csv_file' => 'required|file|mimes:csv,txt|max:5120', // Max 5MB
        ]);

        $file = $request->file('csv_file');
        $filePath = $file->getRealPath();

        // Open and read the file
        $handle = fopen($filePath, 'r');
        $header = fgetcsv($handle);

        if (!$header) {
            return back()->with('error', 'The uploaded file is empty or invalid.');
        }

        // Expected Headers (case-insensitive)
        $expectedHeaders = ['admission no', 'date (yyyy-mm-dd)', 'attendance status', 'remarks'];
        $headerMap = [];

        foreach ($header as $index => $colName) {
            $normalizedColName = strtolower(trim(str_replace('*', '', $colName)));
            if (in_array($normalizedColName, $expectedHeaders)) {
                $headerMap[$normalizedColName] = $index;
            }
        }

        // Ensure required headers exist
        if (!isset($headerMap['admission no']) || !isset($headerMap['date (yyyy-mm-dd)']) || !isset($headerMap['attendance status'])) {
            return back()->with('error', 'CSV is missing required columns. Ensure "Admission No*", "Date (YYYY-MM-DD)*", and "Attendance Status*" exist.');
        }

        $rowNumber = 1; // Header is row 1
        $successCount = 0;
        $errors = [];
        $schoolId = Auth::user()->school_id;

        $validStatuses = ['Present', 'Absent', 'Late', 'Half Day'];

        DB::beginTransaction();

        try {
            while (($row = fgetcsv($handle, 1000, ',')) !== false) {
                $rowNumber++;

                // Skip empty lines safely
                if (empty(array_filter($row))) {
                    continue;
                }

                $admissionNo = isset($headerMap['admission no']) ? trim($row[$headerMap['admission no']]) : null;
                $dateStr = isset($headerMap['date (yyyy-mm-dd)']) ? trim($row[$headerMap['date (yyyy-mm-dd)']]) : null;
                $status = isset($headerMap['attendance status']) ? trim($row[$headerMap['attendance status']]) : null;
                $remarks = isset($headerMap['remarks']) && isset($row[$headerMap['remarks']]) ? trim($row[$headerMap['remarks']]) : null;

                // Basic mandatory field validation
                if (empty($admissionNo) || empty($dateStr) || empty($status)) {
                    $errors[] = "Row {$rowNumber}: Admission No, Date, and Attendance Status are mandatory.";
                    continue;
                }

                // Status Validation
                $statusFormatted = ucwords(strtolower($status));
                if (!in_array($statusFormatted, $validStatuses)) {
                    $errors[] = "Row {$rowNumber}: Invalid status '{$status}'. Allowed values: Present, Absent, Late, Half Day.";
                    continue;
                }

                // Date Validation
                try {
                    $date = Carbon::parse($dateStr)->format('Y-m-d');
                } catch (\Exception $e) {
                    $errors[] = "Row {$rowNumber}: Invalid date format '{$dateStr}'. Expecting YYYY-MM-DD.";
                    continue;
                }

                // 1. Find the Student by Admission No
                $student = Student::where('school_id', $schoolId)
                    ->where('admission_no', $admissionNo)
                    ->first();

                if (!$student) {
                    $errors[] = "Row {$rowNumber}: No active student found with Admission No '{$admissionNo}'.";
                    continue;
                }

                // 2. Determine the student's current active session (Class and Section)
                $currentSession = app(\App\Services\Academic\AcademicYearService::class)->currentOrNull($schoolId);

                if (!$currentSession) {
                    $errors[] = "System Error: No active academic session found.";
                    break;
                }

                $studentSession = $student->sessions()
                    ->where('academic_session_id', $currentSession->id)
                    ->first();

                if (!$studentSession || !$studentSession->school_class_id || !$studentSession->section_id) {
                    $errors[] = "Row {$rowNumber}: Student '{$student->full_name}' is not assigned to a class/section in the current session.";
                    continue;
                }

                // 3. Update or Create the Attendance Record
                StudentAttendance::updateOrCreate(
                    [
                        'student_id' => $student->id,
                        'attendance_date' => $date,
                    ],
                    [
                        'school_id' => $schoolId,
                        'school_class_id' => $studentSession->school_class_id,
                        'section_id' => $studentSession->section_id,
                        'status' => $statusFormatted,
                        'method' => 'manual',
                        'remarks' => $remarks,
                    ]
                );

                $successCount++;
            }

            // Rollback if any errors
            if (count($errors) > 0) {
                DB::rollBack();
                return back()->with('import_errors', $errors)->with('error', 'Import failed due to data errors. No attendance was recorded.');
            }

            DB::commit();
            fclose($handle);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Student Attendance Bulk Import Failed: ' . $e->getMessage());
            return back()->with('error', 'An unexpected error occurred during import. Please check logs.');
        }

        return redirect()->route('school.student-attendance.index')->with('success', "Successfully recorded attendance for {$successCount} student(s).");
    }

    /**
     * Download a blank CSV template for generic bulk upload.
     */
    public function downloadTemplate()
    {
        $headers = [
            'Content-type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="student_attendance_bulk_upload_template.csv"',
            'Pragma' => 'no-cache',
            'Cache-Control' => 'must-revalidate, post-check=0, pre-check=0',
            'Expires' => '0',
        ];

        $columns = ['Admission No*', 'Date (YYYY-MM-DD)*', 'Attendance Status*', 'Remarks'];

        $callback = function () use ($columns) {
            $file = fopen('php://output', 'w');
            fputcsv($file, $columns);

            // Helpful example rows
            fputcsv($file, ['ADM1001', date('Y-m-d'), 'Present', '']);
            fputcsv($file, ['ADM1002', date('Y-m-d'), 'Absent', 'Sick leave']);

            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    /**
     * Export attendance dynamically based on Class, Section, and Date.
     * Generates a pre-filled CSV that acts as an "offline grading" template.
     */
    public function exportAttendance(Request $request)
    {
        $request->validate([
            'class_id' => 'required|exists:school_classes,id',
            'section_id' => 'required|exists:sections,id',
            'date' => 'required|date',
        ]);

        $user = Auth::user();
        $classId = $request->class_id;
        $sectionId = $request->section_id;
        $selectedDate = Carbon::parse($request->date)->format('Y-m-d');

        // Security check for teachers
        if ($user->user_type === 'teacher' && $user->staff) {
            $teacherSectionIds = $user->staff->getAllottedSectionIds();
            if (!$teacherSectionIds->contains($sectionId)) {
                abort(403, 'You are not authorized to export attendance for this section.');
            }
        }

        $currentSession = app(\App\Services\Academic\AcademicYearService::class)->current($user->school_id);
        $enr = Student::ENROLLMENT_ALIAS;

        // Exporting a CLOSED year's attendance must reproduce that year's sheet — the
        // students who left mid-year and the batch that has since passed out were on it.
        // In the live year it stays a roster export. See StudentAttendanceController.
        $students = (\App\Support\AcademicContext::isHistorical()
                ? Student::onRegister($currentSession->id)
                : Student::onRoster($currentSession->id))
            ->where("{$enr}.school_class_id", $classId)
            ->where("{$enr}.section_id", $sectionId)
            ->orderByRaw('CAST(students.roll_no AS UNSIGNED), students.roll_no')
            ->get();

        // Fetch existing attendance
        $attendances = StudentAttendance::where('school_class_id', $classId)
            ->where('section_id', $sectionId)
            ->whereDate('attendance_date', $selectedDate)
            ->pluck('status', 'student_id');

        $headers = [
            'Content-type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="attendance_export_' . $selectedDate . '.csv"',
            'Pragma' => 'no-cache',
            'Cache-Control' => 'must-revalidate, post-check=0, pre-check=0',
            'Expires' => '0',
        ];

        $columns = [
            'Roll No',
            'Student Name',
            'Admission No*',
            'Date (YYYY-MM-DD)*',
            'Attendance Status*',
            'Remarks'
        ];

        $callback = function () use ($students, $attendances, $selectedDate, $columns) {
            $file = fopen('php://output', 'w');
            fputcsv($file, $columns);

            foreach ($students as $student) {
                $status = $attendances[$student->id] ?? 'Present'; // Default to Present if not marked
                fputcsv($file, [
                    $student->roll_no,
                    $student->full_name,
                    $student->admission_no,
                    $selectedDate,
                    $status,
                    '' // Remarks empty by default in export
                ]);
            }

            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }
}
