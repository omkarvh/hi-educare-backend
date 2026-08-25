<?php

namespace App\Services;

use App\Models\ExamMark;
use App\Models\ExamMarkDistribution;
use App\Models\Student;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\Protection;
use PhpOffice\PhpSpreadsheet\Cell\DataValidation;

class MarksExcelService
{
    /**
     * Generate a downloadable Excel template pre-filled with student names,
     * columns for each exam distribution component, and max marks info.
     *
     * @param int $examId
     * @param int $classId
     * @param int $sectionId
     * @param int $subjectId
     * @param int $sessionId  The active academic session
     * @return string  Absolute path to the generated temporary file
     */
    public function exportTemplate(
        int $examId,
        int $classId,
        int $sectionId,
        int $subjectId,
        int $sessionId,
        bool $includeMarks = false,
    ): string {
        $schoolId = Auth::user()->school_id;

        // Get all distributions for this exam + class + subject
        $distributions = ExamMarkDistribution::where('school_id', $schoolId)
            ->where('exam_id', $examId)
            ->where('school_class_id', $classId)
            ->where('subject_id', $subjectId)
            ->with(['examType'])
            ->orderBy('id')
            ->get();

        if ($distributions->isEmpty()) {
            throw new \RuntimeException('No mark distributions found for this exam/class/subject combination.');
        }

        // The same population the on-screen marks grid shows, so the template and
        // the grid can never disagree about who is in the class.
        $enr = Student::ENROLLMENT_ALIAS;

        $students = Student::onRegister($sessionId)
            ->withoutExited()
            ->where('students.school_id', $schoolId)
            ->where("{$enr}.school_class_id", $classId)
            ->where("{$enr}.section_id", $sectionId)
            ->orderByRaw('CAST(students.roll_no AS UNSIGNED), students.roll_no')
            ->get(['students.id', 'students.admission_no', 'students.roll_no', 'students.first_name', 'students.last_name']);

        if ($students->isEmpty()) {
            throw new \RuntimeException('No students found in this section.');
        }

        // Fetch existing marks to pre-fill IF requested
        $existingMarks = collect();
        if ($includeMarks) {
            $existingMarks = ExamMark::where('school_id', $schoolId)
                ->whereIn('student_id', $studentIds)
                ->whereIn('exam_mark_distribution_id', $distributions->pluck('id'))
                ->get()
                ->groupBy('student_id');
        }

        // Fetch names for the info header row
        $examName = \App\Models\Exam::find($examId)->name ?? 'Unknown Exam';
        $className = \App\Models\SchoolClass::find($classId)->name ?? 'Unknown Class';
        $sectionName = \App\Models\Section::find($sectionId)->name ?? 'Unknown Section';
        $subjectName = \App\Models\Subject::find($subjectId)->name ?? 'Unknown Subject';

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Marks Entry');

        // ── Row 1: Metadata (hidden row for import parsing) ──
        $sheet->setCellValue('A1', 'exam_id:' . $examId);
        $sheet->setCellValue('B1', 'class_id:' . $classId);
        $sheet->setCellValue('C1', 'section_id:' . $sectionId);
        $sheet->setCellValue('D1', 'subject_id:' . $subjectId);
        $sheet->setCellValue('E1', 'session_id:' . $sessionId);
        $sheet->getRowDimension(1)->setVisible(false);

        // ── Row 2: Visible Info Header (Exam / Class / Section / Subject) ──
        $sheet->setCellValue('A2', 'Exam: ' . $examName);
        $sheet->setCellValue('C2', 'Class: ' . $className . ' - Section ' . $sectionName);
        $sheet->setCellValue('E2', 'Subject: ' . $subjectName);
        $sheet->mergeCells('A2:B2');
        $sheet->mergeCells('C2:D2');

        // Calculate the range for the subject info cell based on number of distributions
        $lastDistCol = chr(ord('D') + count($distributions));
        $sheet->mergeCells('E2:' . $lastDistCol . '2');

        $sheet->getStyle('A2:' . $lastDistCol . '2')->applyFromArray([
            'font' => ['bold' => true, 'size' => 12, 'color' => ['rgb' => '1F4E79']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'D6E4F0']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_LEFT, 'vertical' => Alignment::VERTICAL_CENTER],
        ]);
        $sheet->getRowDimension(2)->setRowHeight(28);

        // ── Row 3: Column Headers ──
        $sheet->setCellValue('A3', 'Roll No');
        $sheet->setCellValue('B3', 'Admission No');
        $sheet->setCellValue('C3', 'Student Name');

        $col = 'D';
        foreach ($distributions as $dist) {
            $componentName = $dist->examType->name ?? 'Component';
            $sheet->setCellValue($col . '3', $componentName . ' (Max: ' . $dist->max_marks . ')');
            $col++;
        }
        $sheet->setCellValue($col . '3', 'Attendance (P/A)');

        // Style header (Row 3)
        $lastCol = $col;
        $headerRange = 'A3:' . $lastCol . '3';
        $sheet->getStyle($headerRange)->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '4472C4']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER, 'wrapText' => true],
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN]],
        ]);
        $sheet->getRowDimension(3)->setRowHeight(25);

        // ── Data Rows (starting Row 4) ──
        $row = 4;
        foreach ($students as $student) {
            $fullName = trim(($student->first_name ?? '') . ' ' . ($student->last_name ?? ''));
            $sheet->setCellValue('A' . $row, $student->roll_no ?? '');
            $sheet->setCellValue('B' . $row, $student->admission_no ?? '');
            $sheet->setCellValue('C' . $row, $fullName);

            // Lock info columns
            $sheet->getStyle('A' . $row . ':C' . $row)->getProtection()
                ->setLocked(Protection::PROTECTION_PROTECTED);

            // Pre-fill existing marks only if requested
            $studentMarks = $includeMarks ? $existingMarks->get($student->id) : null;
            $col = 'D';
            $defaultStatus = 'P';

            foreach ($distributions as $dist) {
                $markRecord = $studentMarks?->firstWhere('exam_mark_distribution_id', $dist->id);
                if ($markRecord) {
                    if ($markRecord->attendance_status === 'absent') {
                        $sheet->setCellValue($col . $row, '');
                        $defaultStatus = 'A';
                    } else {
                        $sheet->setCellValue($col . $row, $markRecord->marks_obtained);
                    }
                }

                // Add decimal validation: 0 to max_marks
                $validation = $sheet->getCell($col . $row)->getDataValidation();
                $validation->setType(DataValidation::TYPE_DECIMAL);
                $validation->setErrorStyle(DataValidation::STYLE_STOP);
                $validation->setAllowBlank(true);
                $validation->setShowErrorMessage(true);
                $validation->setErrorTitle('Invalid Marks');
                $validation->setError('Marks must be between 0 and ' . $dist->max_marks);
                $validation->setFormula1(0);
                $validation->setFormula2($dist->max_marks);

                $col++;
            }

            // Attendance Status: P or A
            $sheet->setCellValue($col . $row, $defaultStatus);
            $attendanceValidation = $sheet->getCell($col . $row)->getDataValidation();
            $attendanceValidation->setType(DataValidation::TYPE_LIST);
            $attendanceValidation->setErrorStyle(DataValidation::STYLE_STOP);
            $attendanceValidation->setAllowBlank(false);
            $attendanceValidation->setShowDropDown(true);
            $attendanceValidation->setFormula1('"P,A"');

            // Store student_id in a hidden column for import mapping
            $studentIdCol = chr(ord($col) + 1);
            $sheet->setCellValue($studentIdCol . $row, $student->id);

            $row++;
        }

        // Hide student_id column
        $lastColLetter = chr(ord($lastCol) + 1);
        $sheet->getColumnDimension($lastColLetter)->setVisible(false);

        // Auto-size basic info columns
        $sheet->getColumnDimension('A')->setWidth(10);
        $sheet->getColumnDimension('B')->setWidth(15);
        $sheet->getColumnDimension('C')->setWidth(30);

        // Center-align everything in the data range
        $dataRange = 'A4:' . $lastCol . ($row - 1);
        $sheet->getStyle($dataRange)->applyFromArray([
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN]],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
        ]);

        // Row for distribution IDs (hidden)
        $sheet->setCellValue('A' . $row, 'dist_ids');
        $col = 'D';
        foreach ($distributions as $dist) {
            $sheet->setCellValue($col . $row, $dist->id);
            $col++;
        }
        $sheet->getRowDimension($row)->setVisible(false);

        // Save to file
        $filename = 'marks_template_' . time() . '.xlsx';
        $disk = \Illuminate\Support\Facades\Storage::disk('local');

        if (!$disk->exists('temp')) {
            $disk->makeDirectory('temp');
        }

        $tempPath = $disk->path('temp/' . $filename);

        $writer = new Xlsx($spreadsheet);
        $writer->save($tempPath);

        return $tempPath;
    }

    /**
     * Import marks from an uploaded Excel file.
     *
     * @param string $filePath  Absolute path to the uploaded xlsx file.
     * @return array{success: int, errors: array<string>}
     */
    public function importMarks(string $filePath): array
    {
        $schoolId = Auth::user()->school_id;
        $spreadsheet = IOFactory::load($filePath);
        $sheet = $spreadsheet->getActiveSheet();

        $success = 0;
        $errors = [];

        // Parse metadata from hidden row 1
        $examId = $this->parseMetaValue($sheet->getCell('A1')->getValue(), 'exam_id');
        $classId = $this->parseMetaValue($sheet->getCell('B1')->getValue(), 'class_id');

        if (!$examId || !$classId) {
            return ['success' => 0, 'errors' => ['Invalid template: metadata row missing or corrupted. Please use a freshly downloaded template.']];
        }

        // Parse distribution IDs by searching for the "dist_ids" marker in Column A
        // Google Sheets etc. might add trailing empty rows, so we search backwards
        $highestRow = $sheet->getHighestRow();
        $markerRow = null;
        for ($r = $highestRow; $r >= 1; $r--) {
            if (trim((string)$sheet->getCell('A' . $r)->getValue()) === 'dist_ids') {
                $markerRow = $r;
                break;
            }
        }

        if (!$markerRow) {
            return ['success' => 0, 'errors' => ['Invalid template: "dist_ids" marker not found. Please use a freshly downloaded template.']];
        }

        $distIds = [];
        $col = 'D';
        while (true) {
            $val = $sheet->getCell($col . $markerRow)->getValue();
            if (empty($val) || !is_numeric($val)) break;
            $distIds[] = (int) $val;
            $col++;
        }

        if (empty($distIds)) {
            return ['success' => 0, 'errors' => ['Invalid template: distribution IDs are missing in the metadata row.']];
        }

        // Verify distributions belong to this school
        $distributions = ExamMarkDistribution::where('school_id', $schoolId)
            ->whereIn('id', $distIds)
            ->get()
            ->keyBy('id');

        if ($distributions->count() !== count($distIds)) {
            return ['success' => 0, 'errors' => ['Template mismatch: some distribution IDs do not belong to this school.']];
        }

        // Parse data rows (row 4 up to markerRow - 1)
        // Calculating column indexes dynamically: A=0, B=1, C=2, D=3...
        // Marks start at D (index 3). Attendance is at index (3 + distCount).
        // Student ID is at index (3 + distCount + 1).
        $distCount = count($distIds);
        $attendanceColIndex = 3 + $distCount;
        $studentIdColIndex = $attendanceColIndex + 1;

        for ($row = 4; $row < $markerRow; $row++) {
            $admissionNo = trim((string) $sheet->getCell('B' . $row)->getValue());
            $studentName = trim((string) $sheet->getCell('C' . $row)->getValue());

            // Get Student ID from the dynamic hidden column
            $studentIdCell = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($studentIdColIndex + 1) . $row;
            $studentId = (int) $sheet->getCell($studentIdCell)->getValue();

            if (!$studentId) {
                // If ID is missing (unlikely in our template), skip empty rows
                if (empty($admissionNo) && empty($studentName)) continue;

                // If ID is missing but row has data, we can't safely import it
                $errors[] = "Row {$row}: Missing student ID marker. Please use the original template.";
                continue;
            }

            // Verify student belongs to this school
            $studentExists = Student::where('id', $studentId)
                ->where('school_id', $schoolId)
                ->exists();
            if (!$studentExists) {
                $errors[] = "Row {$row}: Student \"{$studentName}\" does not belong to this school.";
                continue;
            }

            // Read attendance
            $attendanceCol = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($attendanceColIndex + 1);
            $attendanceVal = strtoupper(trim((string) $sheet->getCell($attendanceCol . $row)->getValue()));
            $attendance = ($attendanceVal === 'A') ? 'absent' : 'present';

            // Read marks for each distribution
            $col = 'D';
            foreach ($distIds as $distId) {
                $dist = $distributions->get($distId);
                if (!$dist) {
                    $col++;
                    continue;
                }

                $marksRaw = $sheet->getCell($col . $row)->getValue();

                if ($attendance === 'absent') {
                    // Absent: save null marks
                    ExamMark::updateOrCreate(
                        ['student_id' => $studentId, 'exam_mark_distribution_id' => $distId],
                        ['school_id' => $schoolId, 'marks_obtained' => null, 'attendance_status' => 'absent']
                    );
                } else {
                    $marks = is_numeric($marksRaw) ? (float) $marksRaw : null;

                    if ($marks !== null && ($marks < 0 || $marks > $dist->max_marks)) {
                        $componentLabel = $dist->examType->name ?? 'Component';
                        $errors[] = "Row {$row}, {$componentLabel}: Marks {$marks} exceeds max {$dist->max_marks}. Skipped.";
                        $col++;
                        continue;
                    }

                    ExamMark::updateOrCreate(
                        ['student_id' => $studentId, 'exam_mark_distribution_id' => $distId],
                        ['school_id' => $schoolId, 'marks_obtained' => $marks, 'attendance_status' => 'present']
                    );
                }

                $success++;
                $col++;
            }
        }

        // Cleanup temp file
        if (file_exists($filePath)) {
            @unlink($filePath);
        }

        return ['success' => $success, 'errors' => $errors];
    }

    /**
     * Parse a metadata cell value like "exam_id:42" into the integer value.
     */
    private function parseMetaValue(?string $cellValue, string $key): ?int
    {
        if (!$cellValue || !str_starts_with($cellValue, $key . ':')) {
            return null;
        }
        $val = substr($cellValue, strlen($key) + 1);
        return is_numeric($val) ? (int) $val : null;
    }
}
