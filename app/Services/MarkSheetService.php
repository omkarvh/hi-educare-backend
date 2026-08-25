<?php

namespace App\Services;

use App\Models\AcademicSession;
use App\Models\Exam;
use App\Models\ExamMark;
use App\Models\ExamMarkDistribution;
use App\Models\Grade;
use App\Models\ReportCardSetup;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\StudentCocurricularGrade;
use Illuminate\Support\Facades\DB;

/**
 * A dedicated service to handle all the complex logic of generating student marksheets.
 * This centralizes the logic, keeping controllers clean and the process reusable
 * for both the School Admin panel and the Parent Portal.
 */
class MarkSheetService
{
    use \App\Traits\ParsesTemplateLoops;

    /**
     * The session whose elective choices govern this run. Set at the top of
     * generate() and read by subjectsForStudent() so every subject list on the
     * report card reflects only the electives the student actually took.
     */
    private ?int $electiveSessionId = null;

    /** Per-run memo of a class's full subject list, keyed by class id. */
    private array $classSubjectsMemo = [];

    /** Per-run memo of a student's ELECTIVE-FILTERED subjects, keyed by "student:class:session". */
    private array $studentSubjectMemo = [];

    /**
     * A class's subjects, filtered down to the ones THIS student actually takes
     * (compulsory + their chosen electives) for the run's session.
     *
     * This is the single choke point every subject list on the report card flows
     * through. When no session context or no elective choice exists it returns the
     * full class list unchanged, so classes that never used electives are untouched.
     */
    private function subjectsForStudent(int $studentId, int $classId): \Illuminate\Support\Collection
    {
        $subjects = $this->classSubjectsMemo[$classId]
            ??= SchoolClass::with('subjects')->findOrFail($classId)->subjects;

        $sessionId = $this->electiveSessionId;
        if (!$sessionId) {
            return $subjects;
        }

        $memoKey = $studentId . ':' . $classId . ':' . $sessionId;
        if (isset($this->studentSubjectMemo[$memoKey])) {
            return $this->studentSubjectMemo[$memoKey];
        }

        $student = Student::find($studentId);
        if (!$student) {
            return $this->studentSubjectMemo[$memoKey] = $subjects;
        }

        $filtered = $subjects
            ->filter(fn ($subject) => $student->takesExamSubject($subject, $sessionId))
            ->values();

        return $this->studentSubjectMemo[$memoKey] = $filtered;
    }

    /**
     * The main public method to generate a marksheet.
     * It orchestrates the data fetching, calculations, and HTML rendering.
     *
     * @param ReportCardSetup $setup The report card configuration to use.
     * @param Student $student The student for whom to generate the marksheet.
     * @param int|null $sessionId The academic session governing elective choices.
     *        Callers with an authoritative session (bulk job, past-session views)
     *        MUST pass it; otherwise it resolves from the current/pinned session.
     * @return string The final, rendered HTML of the marksheet.
     */
    public function generate(ReportCardSetup $setup, Student $student, ?int $sessionId = null): string
    {
        // Resolve the session that governs this student's elective choices. The
        // pinned/current session is the right default; the bulk job and past-year
        // views pass it explicitly because no auth/pin exists in those contexts.
        $this->electiveSessionId = $sessionId
            ?? app(\App\Services\Academic\AcademicYearService::class)->currentId($student->school_id);

        $setup->load('exams', 'template');

        // Check for new layout types
        if ($setup->layout === 'modern_v1') {
            return $this->generateModernV1($setup, $student);
        }

        // --- LEGACY LOGIC BELOW ---
        // The template can be gone (design deleted, or never picked). Fail with a
        // sentence the admin can act on instead of "property content on null".
        if (!$setup->template) {
            throw new \RuntimeException(
                "Report card setup \"{$setup->name}\" has no template. Open the setup and select a Report Card Template before generating."
            );
        }

        // Fix: Decode the entire parent template to ensure tags like [component:...] are found.
        $content = html_entity_decode($setup->template->content);
        $classId = $student->currentClassId();
        $sectionId = $student->currentSectionId();

        // --- 1. Calculate the student's rank within their section ---
        $rank = $this->calculateRank($setup, $student, $classId, $sectionId);

        // --- 2. Get the base array of student data using the robust method ---
        $placeholders = $student->getPlaceholderData();
        $grades = Grade::where('school_id', $student->school_id)->orderBy('max_percentage', 'desc')->get();

        // --- 3. Intelligent Logic: Decide which table builder to use ---
        if ($setup->hasColumnConfig()) {
            // NEW: Column-config-driven renderer — uses the JSON designed in the Visual Designer
            $placeholders['[consolidated_marks_table]'] = $this->buildColumnConfigTable(
                $setup->column_config,
                $student->id,
                $setup,
                $classId,
                $rank,
                $grades
            );
            // Also make it available under marks_table for templates referencing either placeholder
            $placeholders['[marks_table]'] = $placeholders['[consolidated_marks_table]'];
        } elseif (str_contains($content, '[consolidated_marks_table]')) {
            // Build the main consolidated marks table for multi-exam reports.
            $placeholders['[consolidated_marks_table]'] = $this->buildConsolidatedMarksTable($student->id, $setup, $classId, $rank, $grades);
        } elseif (str_contains($content, '[marks_table]')) {
            // Build a simple marks table for single-exam reports.
            if ($setup->exams->isNotEmpty()) {
                $exam = $setup->exams->first();
                $placeholders['[marks_table]'] = $this->buildSingleExamMarksTable($student->id, $exam, $classId, $rank, $grades);
                $placeholders['[exam_name]'] = $exam->name;
            }
        } elseif (str_contains($content, '[marks_table_modern]')) {
            // Build the Modern V1 styled marks table
            $placeholders['[marks_table_modern]'] = $this->buildModernMarksTableHtml($setup, $student, $classId, $grades);
        }

        // --- NEW: Custom Visual Table Components ---
        // Match [component:Name]
        if (preg_match_all('/\[component:(.*?)\]/i', $content, $matches)) {
            foreach ($matches[1] as $componentName) {
                $componentHtml = $this->buildCustomTableComponent(strtolower($componentName), $setup, $student, $classId, $grades);
                $placeholders['[component:' . strtolower($componentName) . ']'] = $componentHtml;
            }
        }

        // --- 4. Build the common HTML components ---
        $placeholders['[cocurricular_table]'] = $this->buildCocurricularTableHtml($student->id, $setup);
        $placeholders['[grading_scale_table]'] = $this->buildGradingScaleTableHtml($grades);
        $placeholders['[grading_scale_inline]'] = $this->buildGradingScaleInlineHtml($grades);
        $placeholders['[rank]'] = $rank;
        $placeholders['[result_status]'] = $this->determineResultStatus($student->id, $setup, $classId);

        // --- NEW REMARKS LOGIC ---
        $currentSessionForRemarks = app(\App\Services\Academic\AcademicYearService::class)->currentOrNull();
        if ($currentSessionForRemarks) {
            $sessionTeacherRemark = \App\Models\StudentReportRemark::where('student_id', $student->id)
                ->where('academic_session_id', $currentSessionForRemarks->id)
                ->whereNull('exam_id')
                ->where('remark_type', 'class_teacher')
                ->first();
            $placeholders['[teacher_remark]'] = $sessionTeacherRemark?->remark ?? '';

            $sessionPrincipalRemark = \App\Models\StudentReportRemark::where('student_id', $student->id)
                ->where('academic_session_id', $currentSessionForRemarks->id)
                ->whereNull('exam_id')
                ->where('remark_type', 'principal')
                ->first();
            $placeholders['[principal_remark]'] = $sessionPrincipalRemark?->remark ?? '';

            foreach ($setup->exams as $i => $exam) {
                // Class Teacher Remarks for Exam
                $termTeacherRemark = \App\Models\StudentReportRemark::where('student_id', $student->id)
                    ->where('academic_session_id', $currentSessionForRemarks->id)
                    ->where('exam_id', $exam->id)
                    ->where('remark_type', 'class_teacher')
                    ->first();
                $idx = $i + 1;
                $placeholders["[teacher_remark_term_{$idx}]"] = $termTeacherRemark?->remark ?? '';
                $placeholders["[teacher_remark_{$exam->name}]"] = $termTeacherRemark?->remark ?? '';

                // Principal Remarks for Exam
                $termPrincipalRemark = \App\Models\StudentReportRemark::where('student_id', $student->id)
                    ->where('academic_session_id', $currentSessionForRemarks->id)
                    ->where('exam_id', $exam->id)
                    ->where('remark_type', 'principal')
                    ->first();
                $placeholders["[principal_remark_term_{$idx}]"] = $termPrincipalRemark?->remark ?? '';
                $placeholders["[principal_remark_{$exam->name}]"] = $termPrincipalRemark?->remark ?? '';
            }
        }

        // --- 5. Calculate Attendance for Legacy Templates ---
        // (Reusing logic from ModernV1)
        $attendanceQuery = \App\Models\StudentAttendance::where('student_id', $student->id)
            ->where('school_class_id', $classId)
            ->where('section_id', $sectionId);

        $totalDays = (clone $attendanceQuery)->count();
        $presentDays = (clone $attendanceQuery)->where('status', 'Present')->count();
        $attendancePercentage = $totalDays > 0 ? round(($presentDays / $totalDays) * 100) : 0;

        $placeholders['[present_days]'] = $presentDays;
        $placeholders['[total_days]'] = $totalDays;
        $placeholders['[attendance_percentage]'] = $attendancePercentage;

        // --- NEW: QR CODE SECTION ---
        $sectionConfig = $setup->section_config ?? [];
        if (!empty($sectionConfig['show_qr_code'])) {
            $qrData = $student->admission_no; // Or a custom verification URL if needed
            $qrCode = \SimpleSoftwareIO\QrCode\Facades\QrCode::size(80)->generate($qrData);
            // If it returns a string (SVG), we wrap it. If it needs to be base64 for PDF, we handle that.
            $placeholders['[qr_code]'] = '<div class="qr-code-wrapper">' . $qrCode . '</div>';
        } else {
            $placeholders['[qr_code]'] = '';
        }


        // --- 6. Perform the final replacement on the template content and return the HTML ---
        $finalHtml = str_replace(array_keys($placeholders), array_values($placeholders), $content);

        // --- 7. Inject print-specific CSS to fit A4 at 100% scale ---
        $printCss = '
        <style>
            @media print {
                @page { 
                    size: A4 ' . ($setup->orientation ?? 'portrait') . '; 
                    margin: 8mm; 
                }
                * {
                    -webkit-print-color-adjust: exact !important;
                    print-color-adjust: exact !important;
                    color-adjust: exact !important;
                }
                html, body { 
                    margin: 0 !important; 
                    padding: 0 !important;
                    width: 100% !important;
                }
                .compact-container {
                    max-width: 100% !important;
                    width: 100% !important;
                    margin: 0 auto !important;
                    transform: scale(0.92);
                    transform-origin: top center;
                    border: 4px solid #165402 !important;
                }
                /* Force green backgrounds to print */
                .premium-header {
                    background: #1a5c1a !important;
                    background-color: #1a5c1a !important;
                }
                .marks-table thead th,
                .cocurricular-table thead th,
                .grading-key-table thead th,
                .table-footer,
                .session-badge {
                    background: #165402 !important;
                    background-color: #165402 !important;
                    color: white !important;
                }
                /* Force table borders to print */
                .marks-table, .cocurricular-table, .grading-key-table {
                    border-collapse: collapse !important;
                    border: 1px solid #000 !important;
                }
                .marks-table th, .marks-table td,
                .cocurricular-table th, .cocurricular-table td,
                .grading-key-table th, .grading-key-table td {
                    border: 1px solid #000 !important;
                }
                /* Info row dotted border */
                .info-val {
                    border-bottom: 1px dotted #333 !important;
                }
                /* Result/Attendance box */
                .student-info-grid {
                    border-bottom: 2px solid #165402 !important;
                }
                /* Watermark for print */
                .watermark-layer {
                    opacity: 0.08 !important;
                }
            }
        </style>';

        // Insert print CSS at the end of the content (after the closing </style> or before </body>)
        if (str_contains($finalHtml, '</style>')) {
            $finalHtml = preg_replace('/<\/style>/i', '</style>' . $printCss, $finalHtml, 1);
        } else {
            $finalHtml = $printCss . $finalHtml;
        }

        return $finalHtml;
    }

    /**
     * Generates the Modern V1 Layout.
     */
    private function generateModernV1(ReportCardSetup $setup, Student $student): string
    {
        $classId = $student->currentClassId();
        $sectionId = $student->currentSectionId();
        $grades = Grade::where('school_id', $student->school_id)->orderBy('max_percentage', 'desc')->get();
        $rank = $this->calculateRank($setup, $student, $classId, $sectionId);

        $processedData = $this->gatherStudentDataForModernLayout($setup, $student, $classId, $grades);
        $processedData['rank'] = $rank;

        // Calculate Attendance (Basic implementation)
        // Fixed: Removed academic_session_id check as it doesn't exist in student_attendances table.
        // Using class_id and section_id from the student's current session to assume relevance.
        $attendanceQuery = \App\Models\StudentAttendance::where('student_id', $student->id)
            ->where('school_class_id', $classId)
            ->where('section_id', $sectionId);

        $totalDays = (clone $attendanceQuery)->count();
        $presentDays = (clone $attendanceQuery)->where('status', 'Present')->count();

        $attendance = [
            'total_days' => $totalDays,
            'present_days' => $presentDays,
            'percentage' => $totalDays > 0 ? round(($presentDays / $totalDays) * 100, 2) : 0
        ];

        return view('school.exams.marksheet.templates.modern_v1', [
            'setup' => $setup,
            'student' => $student,
            'exams' => $setup->exams,
            'processedData' => $processedData,
            'attendance' => $attendance,
            'gradingScale' => $grades,
        ])->render();
    }

    /**
     * Gathers structured data for modern layouts.
     */
    private function gatherStudentDataForModernLayout(ReportCardSetup $setup, Student $student, $classId, $grades)
    {
        $subjects = $this->subjectsForStudent($student->id, $classId);
        $exams = $setup->exams;

        $allMarks = ExamMark::where('student_id', $student->id)
            ->whereIn('exam_mark_distribution_id', function ($query) use ($exams, $classId) {
                $query->select('id')->from('exam_mark_distributions')
                    ->whereIn('exam_id', $exams->pluck('id'))
                    ->where('school_class_id', $classId);
            })->get();

        // Pre-fetch ALL distributions in one query, grouped by subject_id and exam_id
        $allDistributions = ExamMarkDistribution::whereIn('exam_id', $exams->pluck('id'))
            ->where('school_class_id', $classId)
            ->get()
            ->groupBy(['subject_id', 'exam_id']);

        $data = ['subjects' => []];
        $grandTotalObtained = 0;
        $grandTotalMax = 0;

        foreach ($subjects as $subject) {
            $row = [
                'name' => $subject->name,
                'code' => $subject->code,
                'exams' => [],
                'total_obtained' => 0,
                'total_max' => 0,
            ];

            foreach ($exams as $exam) {
                // Use pre-fetched data instead of querying per subject per exam
                $dists = $allDistributions->get($subject->id)?->get($exam->id) ?? collect();

                if ($dists->isEmpty()) continue;

                $maxMarks = $dists->sum('max_marks');
                $obtained = 0;
                $isAbsent = false;

                foreach ($dists as $dist) {
                    $mark = $allMarks->where('exam_mark_distribution_id', $dist->id)->first();
                    if ($mark) {
                        if ($mark->attendance_status === 'absent') {
                            $isAbsent = true;
                        } else {
                            $obtained += $mark->marks_obtained;
                        }
                    }
                }

                $row['exams'][$exam->id] = [
                    'obtained' => $isAbsent ? 0 : $obtained,
                    'max' => $maxMarks,
                    'is_absent' => $isAbsent
                ];

                if (!$isAbsent) {
                    $row['total_obtained'] += $obtained;
                    $row['total_max'] += $maxMarks;
                }
            }

            // Calculate Grade for Subject Total
            $percentage = ($row['total_max'] > 0) ? ($row['total_obtained'] / $row['total_max'] * 100) : 0;
            $row['grade'] = $this->getGradeForPercentage($percentage, $grades);

            $data['subjects'][] = $row;
            $grandTotalObtained += $row['total_obtained'];
            $grandTotalMax += $row['total_max'];
        }

        $data['grand_total_obtained'] = $grandTotalObtained;
        $data['grand_total_max'] = $grandTotalMax;
        $overallPercentage = ($grandTotalMax > 0) ? ($grandTotalObtained / $grandTotalMax * 100) : 0;
        $data['overall_percentage'] = round($overallPercentage, 2);
        $data['overall_grade'] = $this->getGradeForPercentage($overallPercentage, $grades);

        return $data;
    }

    /**
     * Calculates the rank of a student within their section for a given report card setup.
     * PERFORMANCE: Uses a static cache to avoid recalculating the whole section for every student
     * during bulk generation.
     * FAIRNESS: Ranks by Cumulative Weighted Percentage instead of raw mark sum.
     */
    private array $rankCache = [];

    private function calculateRank(ReportCardSetup $setup, Student $student, $classId, $sectionId): string
    {
        $cacheKey = "{$setup->id}_{$classId}_{$sectionId}";

        if (!isset($this->rankCache[$cacheKey])) {
            $currentSession = app(\App\Services\Academic\AcademicYearService::class)->currentOrNull();
            if (!$currentSession) return 'N/A';

            // 1. Get all students in this section
            $studentIds = DB::table('student_session')
                ->where('school_class_id', $classId)
                ->where('section_id', $sectionId)
                ->where('academic_session_id', $currentSession->id)
                ->pluck('student_id');

            if ($studentIds->isEmpty()) return 'N/A';

            // 2. Fetch all distributions for this setup once
            $exams = $setup->exams;
            $allDistributions = ExamMarkDistribution::whereIn('exam_id', $exams->pluck('id'))
                ->where('school_class_id', $classId)
                ->get()
                ->groupBy(['subject_id', 'exam_id']);

            $flatDistIds = $allDistributions->flatten()->pluck('id');

            // 3. BULK FETCH ALL MARKS for all students in the section in ONE single query
            // This is the O(1) database impact optimization.
            $allSectionMarks = ExamMark::whereIn('student_id', $studentIds)
                ->whereIn('exam_mark_distribution_id', $flatDistIds)
                ->get()
                ->groupBy('student_id');

            $percentages = [];

            // 4. Calculate for every student in memory (very fast). Each student is
            // ranked over the subjects THEY take — a science pupil's percentage is
            // no longer diluted by the commerce/humanities electives they skipped.
            foreach ($studentIds as $sId) {
                $studentMarks = $allSectionMarks->get($sId) ?? collect();
                $studentSubjects = $this->subjectsForStudent($sId, $classId);
                $percentages[$sId] = $this->calculateFinalWeightedPercentage($sId, $setup, $classId, $studentSubjects, $allDistributions, $studentMarks);
            }

            arsort($percentages);

            $ranks = [];
            $currentRank = 0;
            $lastScore = -1;
            $studentsAtThisScore = 0;

            foreach ($percentages as $sId => $score) {
                $studentsAtThisScore++;
                if (abs((float)$score - (float)$lastScore) > 0.001) {
                    $currentRank += $studentsAtThisScore;
                    $studentsAtThisScore = 0;
                }
                $ranks[$sId] = $currentRank;
                $lastScore = $score;
            }
            $this->rankCache[$cacheKey] = $ranks;
        }

        return (string)($this->rankCache[$cacheKey][$student->id] ?? 'N/A');
    }

    /**
     * Builds the HTML for a consolidated, multi-exam marks table.
     * SMART: Automatically simplifies output for single-exam scenarios by hiding redundant "Grand Total" columns.
     */
    private function buildConsolidatedMarksTable($studentId, ReportCardSetup $setup, $classId, $rank, $grades)
    {
        // === STEP 1: PREPARE ALL DATA IN ADVANCE ===
        $isSimpleSummation = $setup->exams->every(fn($exam) => (float)$exam->pivot->weightage === 100.00);
        $subjects = $this->subjectsForStudent($studentId, $classId);
        $exams = $setup->exams;

        // SMART DETECTION: Check if only one exam is in the report card setup
        $isSingleExam = $exams->count() === 1;

        // Get components PER EXAM (not globally) - this fixes the duplication issue
        // Sort by distribution ID to maintain insertion order (newly added components appear at end)
        $componentsPerExam = [];
        foreach ($exams as $exam) {
            $distributions = ExamMarkDistribution::where('exam_id', $exam->id)
                ->where('school_class_id', $classId)
                ->with('examType')
                ->orderBy('id') // Sort by distribution ID to maintain insertion order
                ->get();

            // Get unique exam types while preserving the order they were first added
            $seenTypes = [];
            $orderedTypes = collect();
            foreach ($distributions as $dist) {
                if ($dist->examType && !isset($seenTypes[$dist->examType->id])) {
                    $seenTypes[$dist->examType->id] = true;
                    $orderedTypes->push($dist->examType);
                }
            }
            $componentsPerExam[$exam->id] = $orderedTypes;
        }

        $allDistributions = ExamMarkDistribution::whereIn('exam_id', $exams->pluck('id'))
            ->where('school_class_id', $classId)->get()
            ->groupBy(['subject_id', 'exam_id', 'exam_type_id']);

        $allMarks = ExamMark::where('student_id', $studentId)
            ->whereIn('exam_mark_distribution_id', $allDistributions->flatten()->pluck('id'))
            ->get()->keyBy('exam_mark_distribution_id');

        // === STEP 2: BUILD THE HTML TABLE HEADER DYNAMICALLY ===
        $html = '<table class="marks-table"><thead>';
        $headerRow1 = '<tr><th rowspan="2">Subject</th>';
        $headerRow2 = '<tr>';

        foreach ($exams as $exam) {
            $examComponents = $componentsPerExam[$exam->id] ?? collect();

            if ($isSingleExam) {
                // Single exam: Add Obtained, Max, Grade columns
                $colspan = $examComponents->count() + 3;
                $headerRow1 .= '<th colspan="' . $colspan . '">' . $exam->name . '</th>';
                foreach ($examComponents as $component) {
                    $headerRow2 .= '<th>' . $component->name . '</th>';
                }
                $headerRow2 .= '<th>Obtained</th><th>Max.</th><th>Grade</th>';
            } else {
                // Multiple exams: Each exam shows its own components + Total + Grade
                $colspan = $examComponents->count() + 2; // components + Total + Grade
                $headerRow1 .= '<th colspan="' . $colspan . '">' . $exam->name . ($isSimpleSummation ? '' : ' (' . (float)$exam->pivot->weightage . '%)') . '</th>';
                foreach ($examComponents as $component) {
                    $headerRow2 .= '<th>' . $component->name . '</th>';
                }
                $headerRow2 .= '<th>Total</th><th>Grade</th>';
            }
        }

        // Only add Grand Total columns if multiple exams
        if (!$isSingleExam) {
            // Build descriptive header like "TERM-1 (50) + TERM-2 (50)"
            $examParts = [];
            foreach ($exams as $exam) {
                $weightage = (int)$exam->pivot->weightage;
                $examParts[] = $exam->name . ' (' . $weightage . ')';
            }
            $grandTotalLabel = implode(' + ', $examParts);

            $headerRow1 .= '<th colspan="3">' . $grandTotalLabel . '</th>';
            $headerRow2 .= '<th>Grand Total<br>out of (100)</th><th>Grade</th><th>Rank</th>';
        }
        $headerRow1 .= '</tr>';
        $headerRow2 .= '</tr>';
        $html .= $headerRow1 . $headerRow2 . '</thead><tbody>';

        // === STEP 3: BUILD THE HTML TABLE BODY ===
        $grandTotalObtained = 0;
        $grandTotalMax = 0;
        $studentGrandTotalWeightedScore = 0;
        $subjectsWithMarks = 0;

        foreach ($subjects as $subject) {
            $html .= '<tr><td class="subject-name">' . strtoupper(e($subject->name)) . '</td>';
            $subjectTotalObtained = 0;
            $subjectTotalMax = 0;
            $subjectFinalWeightedScore = 0;
            $subjectHasMarksInSetup = false;

            foreach ($exams as $exam) {
                $examComponents = $componentsPerExam[$exam->id] ?? collect();
                $termTotalObtained = 0;
                $termTotalMax = 0;
                $termHasAbsentComponent = false;

                $examDistributionsForSubject = $allDistributions->get($subject->id)?->get($exam->id);

                // Loop through THIS EXAM's components — track absence PER COMPONENT
                foreach ($examComponents as $component) {
                    $dist = $examDistributionsForSubject?->get($component->id)?->first();
                    if ($dist) {
                        $subjectHasMarksInSetup = true;
                        $mark = $allMarks->get($dist->id);
                        $componentAbsent = $mark && $mark->attendance_status === 'absent';

                        if ($componentAbsent) {
                            $termHasAbsentComponent = true;
                            $html .= '<td>AB</td>';
                        } elseif ($mark) {
                            $obtained = (float) $mark->marks_obtained;
                            $html .= '<td>' . $this->formatMarks($obtained, $setup) . '</td>';
                            $termTotalObtained += $obtained;
                        } else {
                            $html .= '<td>--</td>';
                        }
                        $termTotalMax += $dist->max_marks;
                    } else {
                        $html .= '<td>--</td>';
                    }
                }

                if ($isSingleExam) {
                    $subjectTotalObtained = $termTotalObtained;
                    $subjectTotalMax = $termTotalMax;
                    $percentage = ($subjectTotalMax > 0) ? ($subjectTotalObtained / $subjectTotalMax) * 100 : 0;
                    $grade = $this->getGradeForPercentage($percentage, $grades);

                    $html .= '<td><b>' . $this->formatMarks($subjectTotalObtained, $setup) . '</b></td>';
                    $html .= '<td><b>' . $this->formatMarks($subjectTotalMax, $setup) . '</b></td>';
                    $html .= '<td><b>' . $grade . '</b></td>';
                } else {
                    $html .= '<td><b>' . ($termTotalMax > 0 ? $this->formatMarks($termTotalObtained, $setup) : '--') . '</b></td>';
                    $termPercentage = ($termTotalMax > 0) ? ($termTotalObtained / $termTotalMax) * 100 : 0;
                    $termGrade = $this->getGradeForPercentage($termPercentage, $grades);
                    $html .= '<td>' . $termGrade . '</td>';
                }

                if ($termTotalMax > 0) {
                    $termPercentage = ($termTotalObtained / $termTotalMax) * 100;
                    $subjectFinalWeightedScore += $termPercentage * ($exam->pivot->weightage / 100);
                    if (!$isSingleExam) {
                        $subjectTotalObtained += $termTotalObtained;
                        $subjectTotalMax += $termTotalMax;
                    }
                }
            }

            if ($subjectHasMarksInSetup) $subjectsWithMarks++;

            // Only add Grand Total columns for multiple exams
            if (!$isSingleExam) {
                // Calculate as percentage out of 100
                $percentage = ($subjectTotalMax > 0) ? ($subjectTotalObtained / $subjectTotalMax) * 100 : 0;
                $finalScore = $isSimpleSummation ? round($percentage, 2) : round($subjectFinalWeightedScore, 2);
                $finalMax = 100; // Always show out of 100
                $finalGrade = $this->getGradeForPercentage($percentage, $grades);

                $html .= '<td><b>' . number_format($finalScore, 2) . '</b></td>';
                $html .= '<td>' . $finalGrade . '</td>';
                $html .= '<td>' . $rank . '</td>';
            }

            $html .= '</tr>';

            $grandTotalObtained += $subjectTotalObtained;
            $grandTotalMax += $subjectTotalMax;
            $studentGrandTotalWeightedScore += $subjectFinalWeightedScore;
        }
        $html .= '</tbody>';

        // === STEP 4: BUILD THE HTML TABLE FOOTER ===
        $html .= '<tfoot class="table-footer">';

        // Calculate total columns dynamically based on per-exam components
        $totalColumns = 1; // Subject column
        foreach ($exams as $exam) {
            $examComponents = $componentsPerExam[$exam->id] ?? collect();
            if ($isSingleExam) {
                $totalColumns += $examComponents->count() + 3; // components + Obtained + Max + Grade
            } else {
                $totalColumns += $examComponents->count() + 2; // components + Total + Grade
            }
        }

        if ($isSingleExam) {
            $finalPercentage = ($grandTotalMax > 0) ? ($grandTotalObtained / $grandTotalMax) * 100 : 0;

            // Total row
            $html .= '<tr><td colspan="' . ($totalColumns - 3) . '" style="text-align:right;"><b>TOTAL</b></td>';
            $html .= '<td><b>' . $this->formatMarks($grandTotalObtained, $setup) . '</b></td><td><b>' . $this->formatMarks($grandTotalMax, $setup) . '</b></td><td></td></tr>';

            // Overall Percentage & Rank row
            $html .= '<tr><td colspan="' . ($totalColumns - 2) . '" style="text-align:right;"><b>Overall Percentage & Rank</b></td>';
            $html .= '<td colspan="2"><b>' . round($finalPercentage, 2) . '% | Rank: ' . $rank . '</b></td></tr>';
        } else {
            // Multi-exam footer - show Overall Marks | Percentage | Grade | Rank
            // Calculate weighted score - divide by number of exams for average
            $examCount = $exams->count();
            $avgObtained = $examCount > 0 ? $grandTotalObtained / $examCount : 0;
            $avgMax = $examCount > 0 ? $grandTotalMax / $examCount : 0;

            $finalPercentage = ($grandTotalMax > 0) ? ($grandTotalObtained / $grandTotalMax) * 100 : 0;
            $overallGrade = $this->getGradeForPercentage($finalPercentage, $grades);

            // Calculate total columns including Grand Total section (3 columns)
            $allColumns = $totalColumns + 3;

            $html .= '<tr class="overall-summary">';
            $html .= '<td colspan="' . ceil($allColumns / 4) . '" style="text-align:left;"><b>Overall Marks : ' . number_format($avgObtained, 2) . '/' . intval($avgMax) . '</b></td>';
            $html .= '<td colspan="' . ceil($allColumns / 4) . '" style="text-align:center;"><b>Percentage : ' . round($finalPercentage, 2) . '</b></td>';
            $html .= '<td colspan="' . ceil($allColumns / 4) . '" style="text-align:center;"><b>Grade : ' . $overallGrade . '</b></td>';
            $html .= '<td colspan="' . ($allColumns - ceil($allColumns / 4) * 3) . '" style="text-align:center;"><b>Rank : ' . $rank . '</b></td>';
            $html .= '</tr>';
        }
        $html .= '</tfoot></table>';

        return $html;
    }

    /**
     * Calculates the final weighted percentage for a single student for ranking.
     */
    private function calculateFinalWeightedPercentage(
        $studentId,
        ReportCardSetup $setup,
        $classId,
        $subjects = null,
        $allDistributions = null,
        $allMarks = null
    ) {
        if (!$subjects) {
            $subjects = SchoolClass::with('subjects')->findOrFail($classId)->subjects;
        }

        if ($subjects->isEmpty()) {
            return 0;
        }

        // Fetch distributions if not provided
        if (!$allDistributions) {
            $allDistributions = ExamMarkDistribution::whereIn('exam_id', $setup->exams->pluck('id'))
                ->where('school_class_id', $classId)
                ->get()
                ->groupBy(['subject_id', 'exam_id']);
        }

        // Fetch student-specific marks if not provided
        if (!$allMarks) {
            $allMarks = ExamMark::where('student_id', $studentId)
                ->whereIn('exam_mark_distribution_id', $allDistributions->flatten()->pluck('id'))
                ->get();
        }

        // Index marks by distribution ID for fast lookup
        $indexedMarks = $allMarks->keyBy('exam_mark_distribution_id');

        $studentGrandTotalWeightedScore = 0;
        $subjectsWithMarks = 0;

        foreach ($subjects as $subject) {
            $subjectFinalWeightedScore = 0;
            $subjectHasMarksInSetup = false;

            foreach ($setup->exams as $exam) {
                $distributions = $allDistributions->get($subject->id)?->get($exam->id);

                if (!$distributions || $distributions->isEmpty()) {
                    continue;
                }

                $subjectHasMarksInSetup = true;
                $termMax = $distributions->sum('max_marks');

                // Optimized mark retrieval from the pre-indexed collection
                $termObtained = 0;
                $isAbsent = false;

                foreach ($distributions as $dist) {
                    $mark = $indexedMarks->get($dist->id);
                    if ($mark) {
                        if ($mark->attendance_status === 'absent') {
                            $isAbsent = true;
                        } else {
                            $termObtained += (float)$mark->marks_obtained;
                        }
                    }
                }

                if ($isAbsent) {
                    continue;
                }

                $termPercentage = ($termMax > 0) ? ($termObtained / $termMax) * 100 : 0;
                $weightage = $exam->pivot->weightage;
                $subjectFinalWeightedScore += $termPercentage * ($weightage / 100);
            }

            if ($subjectHasMarksInSetup) {
                $studentGrandTotalWeightedScore += $subjectFinalWeightedScore;
                $subjectsWithMarks++;
            }
        }

        return ($subjectsWithMarks > 0) ? round($studentGrandTotalWeightedScore / $subjectsWithMarks, 2) : 0;
    }
    /**
     * Builds a simple HTML table for a single exam's marks.
     */
    private function buildSingleExamMarksTable($studentId, Exam $exam, $classId, $rank, $grades): string
    {
        $subjects = $this->subjectsForStudent($studentId, $classId);

        // Pre-fetch all distributions for this exam+class in one query
        $allDistributions = ExamMarkDistribution::where('exam_id', $exam->id)
            ->where('school_class_id', $classId)
            ->get()
            ->groupBy('subject_id');

        // Pre-fetch all marks for this student + these distributions in one query
        $allMarks = ExamMark::where('student_id', $studentId)
            ->whereIn('exam_mark_distribution_id', $allDistributions->flatten()->pluck('id'))
            ->get()
            ->keyBy('exam_mark_distribution_id');

        $html = '<table class="marks-table"><thead>';
        $html .= '<tr class="table-header"><th>Subject</th><th>Marks Obtained</th><th>Max Marks</th><th>Grade</th></tr>';
        $html .= '</thead><tbody>';
        $totalObtained = 0;
        $totalMax = 0;
        foreach ($subjects as $subject) {
            $distributions = $allDistributions->get($subject->id);
            if (!$distributions || $distributions->isEmpty()) continue;
            $distributionIds = $distributions->pluck('id');
            $subjectMax = $distributions->sum('max_marks');
            $marks = $allMarks->only($distributionIds->toArray());
            $subjectObtained = $marks->where('attendance_status', '!=', 'absent')->sum('marks_obtained');
            $isAbsent = $marks->where('attendance_status', 'absent')->isNotEmpty();
            $percentage = ($subjectMax > 0) ? ($subjectObtained / $subjectMax) * 100 : 0;
            $grade = $this->getGradeForPercentage($percentage, $grades);
            $html .= '<tr><td class="subject-name">' . e($subject->name) . '</td>';
            $html .= '<td class="marks-cell">' . ($isAbsent ? 'AB' : $this->formatMarks($subjectObtained, null)) . '</td>';
            $html .= '<td class="marks-cell">' . $this->formatMarks($subjectMax, null) . '</td>';
            $html .= '<td class="marks-cell">' . ($isAbsent ? 'AB' : $grade) . '</td></tr>';
            if (!$isAbsent) {
                $totalObtained += $subjectObtained;
                $totalMax += $subjectMax;
            }
        }
        $finalPercentage = ($totalMax > 0) ? ($totalObtained / $totalMax) * 100 : 0;
        $finalGrade = $this->getGradeForPercentage($finalPercentage, $grades);
        $html .= '</tbody><tfoot class="table-footer">';
        $html .= '<tr><td>Overall Result</td><td><b>' . $totalObtained . '</b></td><td><b>' . $totalMax . '</b></td><td><b>' . $finalGrade . '</b></td></tr>';
        $html .= '<tr><td colspan="2">Overall Percentage & Rank</td><td colspan="2"><b>' . round($finalPercentage, 2) . '% &nbsp;|&nbsp; Rank: ' . $rank . '</b></td></tr>';
        $html .= '</tfoot></table>';
        return $html;
    }

    /**
     * Builds the HTML table for Cocurricular Grades with Term/Exam awareness.
     */
    private function buildCocurricularTableHtml($studentId, ?ReportCardSetup $setup = null): string
    {
        $currentSession = app(\App\Services\Academic\AcademicYearService::class)->currentOrNull();
        if (!$currentSession) {
            return '';
        }
        $grades = StudentCocurricularGrade::with('cocurricularArea')
            ->where('student_id', $studentId)
            ->where('academic_session_id', $currentSession->id)
            ->get();

        if ($grades->isEmpty()) {
            return '';
        }

        $exams = $setup?->exams ?? collect();
        $isMultiTerm = $exams->isNotEmpty();

        $html = '<table class="cocurricular-table" style="width:100%; border-collapse:collapse; margin-bottom:15px; font-size:11px;">';
        $html .= '<thead><tr class="table-header" style="background:#1a5c1a; color:#fff; border:1px solid #999;">';
        $html .= '<th style="border:1px solid #999; padding:5px; text-align:left;">Co-Scholastic Area</th>';

        if ($isMultiTerm) {
            foreach ($exams as $exam) {
                $html .= '<th style="border:1px solid #999; padding:5px; text-align:center;">' . e($exam->name) . '</th>';
            }
        } else {
            $html .= '<th style="border:1px solid #999; padding:5px; text-align:center;">Grade</th>';
        }

        $html .= '<th style="border:1px solid #999; padding:5px; text-align:left;">Remarks</th></tr></thead><tbody>';

        // Group rows by area name
        $groupedGrades = $grades->groupBy(function ($g) {
            return $g->cocurricularArea->name ?? 'Unknown';
        });

        foreach ($groupedGrades as $areaName => $areaGrades) {
            $html .= '<tr>';
            $html .= '<td class="area-name" style="border:1px solid #999; padding:5px; font-weight:bold;">' . e($areaName) . '</td>';

            $remarks = '';

            if ($isMultiTerm) {
                foreach ($exams as $exam) {
                    $gradeForExam = $areaGrades->firstWhere('exam_id', $exam->id);
                    $gradeVal = $gradeForExam ? e($gradeForExam->grade) : '-';
                    if ($gradeForExam && !empty($gradeForExam->remarks)) {
                        $remarks = e($gradeForExam->remarks); // take last non-empty remark
                    }
                    $html .= '<td class="grade-cell" style="border:1px solid #999; padding:5px; text-align:center; font-weight:bold;">' . $gradeVal . '</td>';
                }
            } else {
                // Fallback to old behavior: just get the first one
                $gradeVal = e($areaGrades->first()->grade);
                $remarks = e($areaGrades->first()->remarks ?? '');
                $html .= '<td class="grade-cell" style="border:1px solid #999; padding:5px; text-align:center; font-weight:bold;">' . $gradeVal . '</td>';
            }

            // If we have a session-level remark (exam_id null), prioritize it over individual exam remarks
            $sessionGrade = $areaGrades->firstWhere('exam_id', null);
            if ($sessionGrade && !empty($sessionGrade->remarks)) {
                $remarks = e($sessionGrade->remarks);
            }

            $html .= '<td style="border:1px solid #999; padding:5px;">' . $remarks . '</td>';
            $html .= '</tr>';
        }
        $html .= '</tbody></table>';
        return $html;
    }

    /**
     * Builds the HTML table for the Grading Scale Key.
     */
    private function buildGradingScaleTableHtml($grades): string
    {
        if ($grades->isEmpty()) {
            return '';
        }
        $html = '<h4 class="section-title">Grading Scale Key</h4>';
        $html .= '<table class="grading-key-table"><thead><tr class="table-header"><th>Grade</th><th>Percentage Range</th><th>Description</th></tr></thead><tbody>';
        foreach ($grades as $grade) {
            $html .= '<tr><td>' . $grade->name . '</td><td>' . $grade->min_percentage . '% - ' . $grade->max_percentage . '%</td><td>' . $grade->description . '</td></tr>';
        }
        $html .= '</tbody></table>';
        return $html;
    }

    /**
     * Builds a compact, inline HTML representation of the Grading Scale.
     */
    private function buildGradingScaleInlineHtml($grades)
    {
        if ($grades->isEmpty()) {
            return '';
        }

        $html = '<div style="font-size: 11px; margin-top: 10px; border: 1px solid #165402; padding: 5px; background: #f9f9f9;">';
        $html .= '<strong style="color:#165402; margin-right: 10px;">GRADING SCALE:</strong> ';

        $items = [];
        foreach ($grades as $grade) {
            $items[] = '<b>' . $grade->name . '</b>: ' . $grade->min_percentage . '-' . $grade->max_percentage . '%';
        }

        $html .= implode(' &nbsp;|&nbsp; ', $items);
        $html .= '</div>';
        return $html;
    }

    /**
     * Finds the correct grade name for a given percentage.
     */
    private function getGradeForPercentage($percentage, $grades): string
    {
        foreach ($grades as $grade) {
            if ($percentage >= $grade->min_percentage && $percentage <= $grade->max_percentage) {
                return $grade->name;
            }
        }
        return 'N/A';
    }

    /**
     * Formats a numeric mark value respecting the report card's decimal preference.
     *
     * @param float|int $value  The raw numeric value.
     * @param ReportCardSetup|null $setup  The setup holding section_config, or null for default (round).
     * @return string  Formatted number string.
     */
    private function formatMarks($value, ?ReportCardSetup $setup): string
    {
        if (!is_numeric($value)) return (string)$value;
        $decimalConfig = $setup->section_config['marks_decimal'] ?? 'decimal_2';
        $precision = match ($decimalConfig) {
            'round'     => 0,
            'decimal_1' => 1,
            'decimal_2' => 2,
            default     => 2
        };
        return number_format((float)$value, $precision, '.', '');
    }

    /**
     * Determine the result status for a student: Promoted, Compartment, Not Promoted, or Absent.
     *
     * Checks each subject's total obtained marks against the sum of passing_marks
     * for all distributions in that subject across all exams in the setup.
     */
    private function determineResultStatus(int $studentId, ReportCardSetup $setup, int $classId): string
    {
        $exams = $setup->exams;
        if ($exams->isEmpty()) {
            return 'Promoted';
        }

        $examIds = $exams->pluck('id');

        // Get all distributions for this class across all exams in the setup
        $distributions = ExamMarkDistribution::whereIn('exam_id', $examIds)
            ->where('school_class_id', $classId)
            ->with('subject')
            ->get();

        if ($distributions->isEmpty()) {
            return 'Promoted';
        }

        // Get all marks for this student across these distributions
        $allMarks = ExamMark::where('student_id', $studentId)
            ->whereIn('exam_mark_distribution_id', $distributions->pluck('id'))
            ->get()
            ->keyBy('exam_mark_distribution_id');

        // Check if student is absent from ALL distributions
        $hasAnyMark = $allMarks->where('attendance_status', '!=', 'absent')->isNotEmpty();
        if ($allMarks->isNotEmpty() && !$hasAnyMark) {
            return 'Absent';
        }

        // Group distributions by subject_id and check pass/fail per subject
        $distributionsBySubject = $distributions->groupBy('subject_id');
        $failedSubjects = [];

        foreach ($distributionsBySubject as $subjectId => $subjectDists) {
            $subjectPassingMarks = $subjectDists->sum('passing_marks');
            $subjectObtained = 0;
            $hasMarksForSubject = false;

            foreach ($subjectDists as $dist) {
                $mark = $allMarks->get($dist->id);
                if ($mark && $mark->attendance_status !== 'absent') {
                    $subjectObtained += (float) $mark->marks_obtained;
                    $hasMarksForSubject = true;
                }
            }

            // Only check pass/fail if marks were actually entered for this subject
            if ($hasMarksForSubject && $subjectPassingMarks > 0 && $subjectObtained < $subjectPassingMarks) {
                $subjectName = $subjectDists->first()->subject?->name ?? 'Subject';
                $failedSubjects[] = $subjectName;
            }
        }

        if (empty($failedSubjects)) {
            return 'Promoted';
        }

        // Configurable threshold for compartment vs outright failure
        $maxCompartment = (int) ($setup->section_config['max_compartment_subjects'] ?? 2);

        if (count($failedSubjects) <= $maxCompartment) {
            return 'Compartment (' . implode(', ', $failedSubjects) . ')';
        }

        return 'Not Promoted';
    }

    /**
     * Builds the HTML for the Modern V1 Marks Table to be used in Visual Editor templates.
     */
    private function buildModernMarksTableHtml(ReportCardSetup $setup, Student $student, $classId, $grades): string
    {
        $processedData = $this->gatherStudentDataForModernLayout($setup, $student, $classId, $grades);
        $exams = $setup->exams;

        // Start HTML Construction with inline styles for PDF compatibility
        $html = '<table style="width: 100%; border-collapse: collapse; font-size: 12px; margin-bottom: 20px;">';

        // --- HEADER ---
        $html .= '<thead><tr>';
        $html .= '<th style="border: 1px solid #ccc; padding: 8px; background-color: #f8f9fa; font-weight: bold; text-transform: uppercase; text-align: left; padding-left: 10px;">Subject</th>';
        foreach ($exams as $exam) {
            $html .= '<th style="border: 1px solid #ccc; padding: 8px; background-color: #f8f9fa; font-weight: bold; text-transform: uppercase; text-align: center;">' . $exam->name . ' <br><span style="font-size:9px">(Weight: ' . (float)$exam->pivot->weightage . '%)</span></th>';
        }
        $html .= '<th style="border: 1px solid #ccc; padding: 8px; background-color: #f8f9fa; font-weight: bold; text-transform: uppercase; text-align: center;">Total</th>';
        $html .= '<th style="border: 1px solid #ccc; padding: 8px; background-color: #f8f9fa; font-weight: bold; text-transform: uppercase; text-align: center;">Grade</th>';
        $html .= '</tr></thead>';

        // --- BODY ---
        $html .= '<tbody>';
        foreach ($processedData['subjects'] as $subject) {
            $html .= '<tr>';
            $html .= '<td style="border: 1px solid #ccc; padding: 8px; text-align: left; padding-left: 10px; font-weight: bold;">' . $subject['name'] . ' <span style="font-size:10px;color:#666;">(' . ($subject['code'] ?? '') . ')</span></td>';

            foreach ($exams as $exam) {
                $val = '-';
                if (isset($subject['exams'][$exam->id])) {
                    $val = $subject['exams'][$exam->id]['obtained'];
                    if ($subject['exams'][$exam->id]['is_absent']) {
                        $val .= ' (AB)';
                    }
                }
                $html .= '<td style="border: 1px solid #ccc; padding: 8px; text-align: center;">' . $val . '</td>';
            }

            $html .= '<td style="border: 1px solid #ccc; padding: 8px; text-align: center;"><b>' . $subject['total_obtained'] . '</b></td>';
            $html .= '<td style="border: 1px solid #ccc; padding: 8px; text-align: center;">' . $subject['grade'] . '</td>';
            $html .= '</tr>';
        }
        $html .= '</tbody>';

        // --- FOOTER ---
        $html .= '<tfoot style="background-color: #f1f1f1; font-weight: bold;">';
        $html .= '<tr>';
        $html .= '<td style="border: 1px solid #ccc; padding: 8px; text-align: left; padding-left: 10px;">Overall Marks : ' . $processedData['grand_total_obtained'] . ' / ' . $processedData['grand_total_max'] . '</td>';
        $colspan = count($exams);
        $html .= '<td colspan="' . $colspan . '" style="border: 1px solid #ccc; padding: 8px; text-align: center;">Percentage : ' . $processedData['overall_percentage'] . '%</td>';
        $html .= '<td colspan="2" style="border: 1px solid #ccc; padding: 8px; text-align: center;">Grade : ' . $processedData['overall_grade'] . '</td>';
        $html .= '</tr>';
        $html .= '</tfoot>';

        $html .= '</table>';
        return $html;
    }

    /**
     * Builds a custom table component by parsing its content and handling loops.
     */
    private function buildCustomTableComponent($componentName, ReportCardSetup $setup, Student $student, $classId, $grades)
    {
        // 1. Handle Hardcoded Core Components
        if ($componentName === 'health_status') {
            return $this->buildHealthStatusTable($student);
        }
        if ($componentName === 'personal_qualities') {
            return $this->buildPersonalQualitiesTable($student);
        }
        if ($componentName === 'abbreviations') {
            return $this->buildAbbreviationsTable();
        }

        if ($componentName === 'attendance') {
            return $this->buildAttendanceTable($student, $setup);
        }

        // 2. Load from Database for custom components
        $component = \App\Models\Certificate::where('type', 'marks_table_component')
            ->where('name', preg_replace('/^[\pZ\pC]+|[\pZ\pC]+$/u', '', $componentName))
            ->first();

        if (!$component) return "<!-- Component '$componentName' not found -->";

        // Fix: Decode HTML entities just in case they were stored safely (e.g., &lt; instead of <)
        // This solves the issue where regex doesn't match encoded tags.
        $html = html_entity_decode($component->content);

        $processedData = $this->gatherStudentDataForModernLayout($setup, $student, $classId, $grades);
        $exams = $setup->exams;

        // 1. Parse EXAM Header Loop
        // Pattern: <!-- LOOP:EXAMS --> ... <!-- ENDLOOP -->
        $html = $this->parseLoop($html, 'EXAMS', $exams, function ($item, $template) {
            $replacements = [
                '[exam.name]' => $item->name,
                '[exam.weight]' => (float)$item->pivot->weightage,
                '[exam.max_marks]' => 100, // Simplification for header
            ];
            return str_replace(array_keys($replacements), array_values($replacements), $template);
        });

        // 2. Parse SUBJECT Loop (and nested Exam loop)
        $html = $this->parseLoop($html, 'SUBJECTS', $processedData['subjects'], function ($subject, $template) use ($exams) {

            // Handle Nested Exam Loop for Marks
            $template = $this->parseLoop($template, 'EXAMS', $exams, function ($exam, $innerTemplate) use ($subject) {
                $val = '-';
                if (isset($subject['exams'][$exam->id])) {
                    $val = $subject['exams'][$exam->id]['obtained'];
                    if ($subject['exams'][$exam->id]['is_absent']) {
                        $val = 'AB'; // Can be customized
                    }
                }

                return str_replace('[exam.mark]', $val, $innerTemplate);
            });

            // Handle Subject Placeholders
            $replacements = [
                '[subject.name]' => $subject['name'],
                '[subject.code]' => $subject['code'] ?? '',
                '[subject.total]' => $subject['total_obtained'],
                '[subject.grade]' => $subject['grade'],
            ];
            return str_replace(array_keys($replacements), array_values($replacements), $template);
        });

        // 3. Replace Global Totals
        $globalReplacements = [
            '[grand_total]' => $processedData['grand_total_obtained'],
            '[grand_max]' => $processedData['grand_total_max'],
            '[overall_percentage]' => $processedData['overall_percentage'],
            '[overall_grade]' => $processedData['overall_grade'],
        ];
        $html = str_replace(array_keys($globalReplacements), array_values($globalReplacements), $html);

        return $html;
    }

    // parseLoop() now lives in App\Traits\ParsesTemplateLoops (used above), so the
    // admit card renderer shares one implementation instead of a second copy.
    // The old version logged a warning whenever a loop key was absent, which fired
    // on every render of a legitimate component that simply doesn't use that key.

    // ─────────────────────────────────────────────────────────────────────────
    // COLUMN-CONFIG DRIVEN MARKS TABLE RENDERER
    // Called when report_card_setups.column_config is not null (Visual Designer).
    // ─────────────────────────────────────────────────────────────────────────

    /**
     * Builds the marks table HTML entirely from a JSON column_config array.
     *
     * Each entry in $columnConfig is a column definition like:
     *   { "type": "exam_component", "label": "Theory", "exam_index": 0, "component_name": "Theory", "visible": true }
     *
     * Supported types:
     *   subject_name    — static subject label cell
     *   exam_component  — marks for one component, one exam
     *   exam_total      — sum of all components for one exam
     *   exam_components — auto-expand all components for one exam + subtotal
     *   grand_total     — weighted grand total across all exams (out of 100)
     *   full_marks      — the configured max for that component (or sum of all)
     *   highest_marks   — class-highest for a component or exam
     *   percentage      — grand total percentage
     *   grade           — grade letter from grading scale
     *   rank            — pre-calculated rank string
     */
    private function buildColumnConfigTable(
        array $columnConfig,
        int $studentId,
        ReportCardSetup $setup,
        int $classId,
        string $rank,
        $grades
    ): string {
        $exams    = $setup->exams;
        $subjects = $this->subjectsForStudent($studentId, $classId);

        // ── Fetch ALL mark data in two queries ─────────────────────────────
        $allDistributions = ExamMarkDistribution::whereIn('exam_id', $exams->pluck('id'))
            ->where('school_class_id', $classId)
            ->with('examType')
            ->get()
            ->groupBy(['subject_id', 'exam_id', 'exam_type_id']);

        $flatDistIds = ExamMarkDistribution::whereIn('exam_id', $exams->pluck('id'))
            ->where('school_class_id', $classId)
            ->pluck('id');

        $allMarks = ExamMark::where('student_id', $studentId)
            ->whereIn('exam_mark_distribution_id', $flatDistIds)
            ->get()
            ->keyBy('exam_mark_distribution_id');

        // ── Pre-compute highest marks per (exam_id, exam_type_id, subject_id) ─
        $highestMarks = DB::table('exam_marks')
            ->join('exam_mark_distributions', 'exam_marks.exam_mark_distribution_id', '=', 'exam_mark_distributions.id')
            ->join('exam_types', 'exam_mark_distributions.exam_type_id', '=', 'exam_types.id')
            ->whereIn('exam_mark_distributions.exam_id', $exams->pluck('id'))
            ->where('exam_mark_distributions.school_class_id', $classId)
            ->where('exam_marks.attendance_status', '!=', 'absent')
            ->groupBy(['exam_mark_distributions.subject_id', 'exam_mark_distributions.exam_id', 'exam_mark_distributions.exam_type_id', 'exam_types.name'])
            ->select([
                'exam_mark_distributions.subject_id',
                'exam_mark_distributions.exam_id',
                'exam_mark_distributions.exam_type_id',
                'exam_types.name as exam_type_name',
                DB::raw('MAX(exam_marks.marks_obtained) as highest'),
            ])
            ->get()
            ->groupBy(['subject_id', 'exam_id', 'exam_type_id']);

        // ── Resolve visible columns (expand exam_components into individual columns) ─
        $resolvedCols = $this->resolveColumns($columnConfig, $exams, $allDistributions);

        // ── Read style config ───────────────────────────────────────────────
        $styleConfig = $setup->style_config ?? [];
        $headerBg    = $styleConfig['header_bg']    ?? '#1a5c1a';
        $headerColor = $styleConfig['header_color'] ?? '#ffffff';
        $borderColor = $styleConfig['border_color'] ?? '#999999';
        $fontSize    = $styleConfig['font_size']    ?? '11px';
        $altRowBg    = $styleConfig['row_alt_bg']   ?? '#f9f9f9';

        // Optimization: Even tighter padding for high-density tables (more than 8 columns)
        $isHighDensity = count($resolvedCols) > 8;
        $padding = $isHighDensity ? '3px 4px' : '5px 7px';
        $fontSize = $isHighDensity && $fontSize === '12px' ? '11px' : $fontSize; // Auto-compact

        $thStyle = "background:{$headerBg};color:{$headerColor};border:1px solid {$borderColor};padding:{$padding};font-size:{$fontSize};text-align:center;font-weight:bold;line-height:1.2;";
        $tdStyle = "border:1px solid {$borderColor};padding:{$padding};font-size:{$fontSize};text-align:center;line-height:1.2;";

        // ── TABLE HEADER ────────────────────────────────────────────────────
        $html = "<table style='width:100%;border-collapse:collapse;margin-bottom:15px;'><thead>";

        // Build group header row (spans over same-exam columns)
        [$groupRow, $groupHeaderNeeded] = $this->buildGroupHeaderRow($resolvedCols, $exams, $thStyle);
        if ($groupHeaderNeeded) {
            $html .= "<tr>{$groupRow}</tr>";
        }

        // Build the label header row
        $html .= "<tr>";
        foreach ($resolvedCols as $col) {
            $html .= "<th style='{$thStyle}'>" . htmlspecialchars($col['label'], ENT_QUOTES) . "</th>";
        }
        $html .= "</tr></thead><tbody>";

        // ── TABLE BODY ──────────────────────────────────────────────────────
        $grandTotalObtained = 0;
        $grandTotalMax      = 0;
        $grandWeightedScore = 0;
        $footerSums         = [];
        $rowNum = 0;

        foreach ($subjects as $subject) {
            $rowBg = ($rowNum++ % 2 === 1) ? "background:{$altRowBg};" : '';
            $html .= "<tr style='{$rowBg}'>";

            $subjectTotals = $this->calculateSubjectTotals($subject->id, $exams, $allDistributions, $allMarks);

            foreach ($resolvedCols as $col) {
                $val = $this->resolveColumnValue($col, $subject, $setup, $allDistributions, $allMarks, $highestMarks, $subjectTotals, $grades, $rank);
                $cellStyle = $tdStyle . (in_array($col['type'], ['subject_name']) ? 'text-align:left;font-weight:bold;padding-left:8px;' : '');
                $html .= "<td style='{$cellStyle}'>{$val}</td>";
            }

            $html .= "</tr>";

            $grandTotalObtained += $subjectTotals['total_obtained'];
            $grandTotalMax      += $subjectTotals['total_max'];
            $grandWeightedScore += $subjectTotals['weighted_score'];

            // Accumulate footer sums for each resolved column
            foreach ($resolvedCols as $idx => $col) {
                if (in_array($col['type'], ['exam_component', 'exam_total', 'grand_total', 'full_marks', 'total_marks', 'total_full_marks'])) {
                    $val = $this->resolveColumnValue($col, $subject, $setup, $allDistributions, $allMarks, $highestMarks, $subjectTotals, $grades, $rank, true);
                    $footerSums[$idx] = ($footerSums[$idx] ?? 0) + (float)strip_tags($val);
                }
            }
        }

        $grandTotalObtained = (float)$grandTotalObtained;
        $grandTotalMax      = (float)$grandTotalMax;

        // ── TABLE FOOTER ────────────────────────────────────────────────────
        $overallPct   = $grandTotalMax > 0 ? round(($grandTotalObtained / max(1, $grandTotalMax)) * 100, 2) : 0;
        $overallGrade = $this->getGradeForPercentage($overallPct, $grades);

        $html .= "<tfoot><tr style='background:{$headerBg};color:{$headerColor};font-weight:bold;'>";
        foreach ($resolvedCols as $idx => $col) {
            $val = match ($col['type']) {
                'subject_name' => 'TOTAL',
                'exam_component', 'exam_total', 'grand_total', 'full_marks', 'total_marks', 'total_full_marks' => '<b>' . $this->formatMarks($footerSums[$idx] ?? 0, $setup) . '</b>',
                'percentage'   => $this->formatMarks($overallPct, $setup) . '%',
                'grade'        => $overallGrade,
                'rank'         => $rank,
                default        => '',
            };
            $html .= "<td style='{$tdStyle}font-weight:bold;'>{$val}</td>";
        }
        $html .= "</tr></tfoot></table>";

        return $html;
    }

    /**
     * Expands exam_components type into individual component columns + subtotal,
     * and filters out invisible columns.
     */
    private function resolveColumns(array $columnConfig, $exams, $allDistributions): array
    {
        $resolved = [];
        foreach ($columnConfig as $col) {
            if (isset($col['visible']) && !$col['visible']) continue;

            if ($col['type'] === 'exam_components') {
                // Auto-expand: find all components for this exam
                // Fix: Don't default to 0 immediately to preserve "unassigned" state for grouping logic
                $examIdx = (isset($col['exam_index']) && $col['exam_index'] !== null && $col['exam_index'] !== '') ? (int)$col['exam_index'] : null;

                // If index is null, we have to pick one for expansion, but we'll mark it as "unassigned"
                $effectiveIdx = $examIdx ?? 0;
                $exam    = $exams->values()->get($effectiveIdx);
                if (!$exam) continue;

                $seenTypes = [];
                $dists = ExamMarkDistribution::where('exam_id', $exam->id)
                    ->with('examType')->get();

                foreach ($dists as $dist) {
                    if ($dist->examType && !isset($seenTypes[$dist->examType->id])) {
                        $seenTypes[$dist->examType->id] = true;
                        $resolved[] = [
                            'type'           => 'exam_component',
                            'label'          => $dist->examType->abbreviation ?: $dist->examType->name,
                            'exam_index'     => $examIdx, // Preserve null if it was null
                            'component_name' => $dist->examType->name,
                            '_exam_type_id'  => $dist->examType->id,
                        ];
                    }
                }
                // Add sub-total for this exam
                if ($col['show_subtotal'] ?? true) {
                    $resolved[] = [
                        'type'       => 'exam_total',
                        'label'      => ($exam->name ?? '') . ' Total',
                        'exam_index' => $examIdx,
                    ];
                }
            } else {
                $resolved[] = $col;
            }
        }
        return $resolved;
    }

    /**
     * Builds the optional "group header" row that spans across same-exam columns.
     * e.g. "TERM-1 (40%)" spanning Theory | Internal | Total columns.
     */
    private function buildGroupHeaderRow(array $resolvedCols, $exams, string $thStyle): array
    {
        // Count consecutive columns per exam_index to build colspan spans
        $groups    = [];
        $lastGroup = null;

        foreach ($resolvedCols as $col) {
            $examIdx  = $col['exam_index'] ?? null;
            $groupKey = ($examIdx !== null && $examIdx !== '') ? "exam_{$examIdx}" : $col['type'];

            if ($lastGroup === $groupKey) {
                $groups[array_key_last($groups)]['span']++;
            } else {
                $groups[] = ['key' => $groupKey, 'span' => 1, 'exam_index' => $examIdx];
                $lastGroup = $groupKey;
            }
        }

        $hasGrouping = count(array_filter($groups, fn($g) => $g['span'] > 1)) > 0;
        if (!$hasGrouping) return ['', false];

        $row = '';
        foreach ($groups as $g) {
            $label = '';
            // Strict check: Only show exam branding if index is explicitly a number
            if ($g['exam_index'] !== null && $g['exam_index'] !== '') {
                $exam  = $exams->values()->get((int)$g['exam_index']);
                $label = $exam ? htmlspecialchars($exam->name . ' (' . (float)$exam->pivot->weightage . '%)', ENT_QUOTES) : '';
            }
            $row .= "<th colspan='{$g['span']}' style='{$thStyle}'>{$label}</th>";
        }
        return [$row, true];
    }

    /**
     * Pre-computes per-subject totals across all exams using weighted formula.
     */
    private function calculateSubjectTotals(int $subjectId, $exams, $allDistributions, $allMarks): array
    {
        $totalObtained = 0;
        $totalMax      = 0;
        $weightedScore = 0;

        foreach ($exams as $exam) {
            $typeGroups = $allDistributions->get($subjectId)?->get($exam->id);
            if (!$typeGroups) continue;

            $dists          = $typeGroups->flatten();
            $examMax        = (float) $dists->sum('max_marks');
            $examObtained   = 0;
            $isAnyAbsent    = false;
            $hasAnyMarks    = false;

            foreach ($dists as $dist) {
                $mark = $allMarks->get($dist->id);
                if ($mark) {
                    $hasAnyMarks = true;
                    if ($mark->attendance_status === 'absent') {
                        $isAnyAbsent = true;
                        break;
                    }
                    $examObtained += (float) $mark->marks_obtained;
                }
            }

            if (!$isAnyAbsent && $examMax > 0 && $hasAnyMarks) {
                $pct = ($examObtained / $examMax) * 100;
                $weightedScore += $pct * ($exam->pivot->weightage / 100);
                $totalObtained += $examObtained;
                $totalMax      += $examMax;
            }
        }

        return [
            'total_obtained' => (float) $totalObtained,
            'total_max'      => (float) $totalMax,
            'weighted_score' => round($weightedScore, 2),
        ];
    }

    /**
     * Resolves the display value for a single cell based on column type.
     */
    private function resolveColumnValue(
        array $col,
        $subject,
        ReportCardSetup $setup,
        $allDistributions,
        $allMarks,
        $allHighests,
        array $subjectTotals,
        $grades,
        string $rank,
        bool $raw = false
    ): string {
        $subjectId = $subject->id;
        $exams     = $setup->exams;
        return match ($col['type']) {
            'subject_name' => $subject->name,

            'total_marks' => (function () use ($setup, $exams, $subjectId, $allDistributions, $allMarks) {
                $total = 0;
                $hasAny = false;
                foreach ($exams as $e) {
                    $typeGroups = $allDistributions->get($subjectId)?->get($e->id);
                    if (!$typeGroups) continue;
                    $dists = $typeGroups->flatten();
                    foreach ($dists as $dist) {
                        $mark = $allMarks->get($dist->id);
                        if ($mark && $mark->attendance_status !== 'absent') {
                            $total += (float)$mark->marks_obtained;
                            $hasAny = true;
                        }
                    }
                }
                return $hasAny ? $this->formatMarks($total, $setup) : '—';
            })(),

            'exam_component' => $this->getComponentValue($col, $subjectId, $setup, $allDistributions, $allMarks, $raw),

            'exam_total' => (function () use ($col, $subjectId, $setup, $allDistributions, $allMarks, $raw) {
                $examIdx = $col['exam_index'] ?? 0;
                $exams   = $setup->exams;
                $exam    = $exams->values()->get((int)$examIdx);
                if (!$exam) return '—';
                $typeGroups = $allDistributions->get($subjectId)?->get($exam->id);
                if (!$typeGroups) return '—';
                $dists       = $typeGroups->flatten();
                $examTotal   = 0;
                $isAnyAbsent = false;
                $hasAnyMarks = false;

                foreach ($dists as $dist) {
                    $mark = $allMarks->get($dist->id);
                    if ($mark) {
                        $hasAnyMarks = true;
                        if ($mark->attendance_status === 'absent') {
                            $isAnyAbsent = true;
                            break;
                        }
                        $examTotal += (float) $mark->marks_obtained;
                    }
                }

                if ($isAnyAbsent) return $raw ? '0' : 'AB';
                if (!$hasAnyMarks) return '—';

                $finalTotal = $this->formatMarks($examTotal, $setup);
                return $raw ? $finalTotal : "<b>{$finalTotal}</b>";
            })(),

            'grand_total'   => (function () use ($subjectTotals, $raw, $setup) {
                if ($subjectTotals['total_max'] <= 0) return '—';
                $val = $this->formatMarks($subjectTotals['weighted_score'], $setup);
                return $raw ? $val : "<b>{$val}</b>";
            })(),
            'percentage'    => ($subjectTotals['total_max'] > 0) ? $this->formatMarks(($subjectTotals['total_obtained'] / max(1, $subjectTotals['total_max'])) * 100, $setup) . '%' : '—',
            'grade'         => ($subjectTotals['total_max'] > 0) ? $this->getGradeForPercentage(
                ($subjectTotals['total_obtained'] / $subjectTotals['total_max']) * 100,
                $grades
            ) : '—',
            'rank'          => $rank,
            'total_full_marks' => (function () use ($exams, $subjectId, $allDistributions) {
                $total = 0;
                foreach ($exams as $e) {
                    $typeGroups = $allDistributions->get($subjectId)?->get($e->id);
                    if ($typeGroups) $total += $typeGroups->flatten()->sum('max_marks');
                }
                return $total ?: '—';
            })(),
            'full_marks'    => (function () use ($col, $subjectId, $exams, $allDistributions) {
                $examIdx = $col['exam_index'] ?? 0;
                $exam    = $exams->values()->get((int)$examIdx);
                if (!$exam) {
                    // Sum across all exams
                    $total = 0;
                    foreach ($exams as $e) {
                        $typeGroups = $allDistributions->get($subjectId)?->get($e->id);
                        if ($typeGroups) $total += $typeGroups->flatten()->sum('max_marks');
                    }
                    return $total ?: '—';
                }
                $compName   = $col['component_name'] ?? null;
                $typeGroups = $allDistributions->get($subjectId)?->get($exam->id);
                if (!$typeGroups) return '—';
                if ($compName) {
                    foreach ($typeGroups as $typeId => $dists) {
                        $dist = $dists->first();
                        if ($dist && $dist->examType && strcasecmp($dist->examType->name, $compName) === 0) {
                            return $dists->sum('max_marks');
                        }
                    }
                    return '—';
                }
                return $typeGroups->flatten()->sum('max_marks');
            })(),

            'highest_marks' => $this->getHighestValue($col, $subjectId, $setup, $allDistributions, $allMarks, $allHighests, $subjectTotals, $grades, $rank),

            default => '—',
        };
    }

    /**
     * Resolves the "subject_name" column (special — overrides the match above).
     * Called instead of resolveColumnValue for subject_name type.
     */
    private function getComponentValue(array $col, int $subjectId, ReportCardSetup $setup, $allDistributions, $allMarks, bool $raw = false): string
    {
        $examIdx    = $col['exam_index'] ?? 0;
        $exams      = $setup->exams;
        $exam       = $exams->values()->get((int)$examIdx);
        $compName   = $col['component_name'] ?? null;
        if (!$exam) return '—';

        $typeGroups = $allDistributions->get($subjectId)?->get($exam->id);
        if (!$typeGroups) return '—';

        $totalObtained = 0;
        $hasAnyMarks   = false;
        $isAnyAbsent   = false;

        foreach ($typeGroups as $typeId => $dists) {
            $dist = $dists->first();
            if (!$dist || !$dist->examType) continue;
            if ($compName && strcasecmp($dist->examType->name, $compName) !== 0) continue;

            $mark     = $allMarks->get($dist->id);
            if ($mark) {
                $hasAnyMarks = true;
                if ($mark->attendance_status === 'absent') {
                    $isAnyAbsent = true;
                    if ($compName) break;
                }
                $totalObtained += (float)$mark->marks_obtained;
            }
        }

        if ($isAnyAbsent && ($compName || !$hasAnyMarks)) return $raw ? '0' : 'AB';
        if (!$hasAnyMarks) return '—';

        $val = $this->formatMarks($totalObtained, $setup);
        return $raw ? $val : "<b>{$val}</b>";
    }

    private function getHighestValue(
        array $col,
        int $subjectId,
        ReportCardSetup $setup,
        $allDistributions,
        $allMarks,
        $allHighests,
        array $subjectTotals,
        $grades,
        string $rank
    ): string {
        $examIdx  = $col['exam_index'] ?? 0;
        $exams    = $setup->exams;
        $exam     = $exams->values()->get((int)$examIdx);
        if (!$exam) return '—';
        $compName = $col['component_name'] ?? null;

        $examHighests = $allHighests->get($subjectId)?->get($exam->id);
        if (!$examHighests) return '—';

        if ($compName) {
            foreach ($examHighests as $typeId => $rows) {
                $row = $rows->first();
                if ($row && isset($row->exam_type_name) && strcasecmp($row->exam_type_name, $compName) === 0) {
                    return $this->formatMarks($row->highest, $setup);
                }
            }
            return '—';
        }

        $highest = 0;
        foreach ($examHighests as $rows) {
            $row = $rows->first();
            if ($row && isset($row->highest)) {
                $highest += (float)$row->highest;
            }
        }
        return $this->formatMarks($highest, $setup);
    }


    private function buildHealthStatusTable(Student $student): string
    {
        $date   = now()->format('d-m-Y');
        $age    = $student->date_of_birth ? now()->diff($student->date_of_birth)->format('%y Years and %m Month') : '—';
        $height = $student->height ?: '—';
        $weight = $student->weight ?: '—';

        return "
        <table class='health-table' style='width:100%; border-collapse:collapse; font-size:11px; border:1px solid #000;'>
            <thead>
                <tr><th colspan='2' style='background:#f0f0f0; border:1px solid #000; padding:4px;'>HEALTH STATUS</th></tr>
            </thead>
            <tbody>
                <tr><td style='border:1px solid #000; padding:3px; font-weight:bold; width:40%;'>DATE</td><td style='border:1px solid #000; padding:3px;'>{$date}</td></tr>
                <tr><td style='border:1px solid #000; padding:3px; font-weight:bold;'>AGE</td><td style='border:1px solid #000; padding:3px;'>{$age}</td></tr>
                <tr><td style='border:1px solid #000; padding:3px; font-weight:bold;'>HEIGHT</td><td style='border:1px solid #000; padding:3px;'>{$height}</td></tr>
                <tr><td style='border:1px solid #000; padding:3px; font-weight:bold;'>WEIGHT</td><td style='border:1px solid #000; padding:3px;'>{$weight}</td></tr>
            </tbody>
        </table>";
    }

    private function buildPersonalQualitiesTable(Student $student): string
    {
        $qualities = ['DISCIPLINE', 'PUNCTUALITY', 'REGULARITY', 'CLEANLINESS', 'OBEDIENCE'];

        // Fetch real grades if available
        $session = app(\App\Services\Academic\AcademicYearService::class)->currentOrNull();
        $grades = \App\Models\StudentCocurricularGrade::where('student_id', $student->id)
            ->where('academic_session_id', $session?->id)
            ->with('cocurricularArea')
            ->get()
            ->keyBy(fn($g) => strtoupper($g->cocurricularArea->name ?? ''));

        $html = "
        <table class='qualities-table' style='width:100%; border-collapse:collapse; font-size:11px; border:1px solid #000;'>
            <thead>
                <tr>
                    <th style='background:#f0f0f0; border:1px solid #000; padding:4px;'>PERSONAL QUALITIES & ATTITUDE</th>
                    <th style='background:#f0f0f0; border:1px solid #000; padding:4px; width:60px;'>GRADE</th>
                </tr>
            </thead>
            <tbody>";

        foreach ($qualities as $q) {
            $grade = $grades->get($q)->grade ?? 'A'; // Default to A if not set, but now it's aware of real data
            $html .= "<tr><td style='border:1px solid #000; padding:3px; font-weight:bold;'>{$q}</td><td style='border:1px solid #000; padding:3px; text-align:center;'>{$grade}</td></tr>";
        }

        $html .= "</tbody></table>";
        return $html;
    }

    private function buildAbbreviationsTable(): string
    {
        return "
        <table class='abbr-table' style='width:100%; border-collapse:collapse; font-size:10px; border:1px solid #000;'>
            <thead>
                <tr><th style='background:#f0f0f0; border:1px solid #000; padding:4px; text-align:left;'>Abbreviations</th></tr>
            </thead>
            <tbody>
                <tr><td style='border:1px solid #000; padding:3px;'><b>P</b> For Successful candidate</td></tr>
                <tr><td style='border:1px solid #000; padding:3px;'><b>Comp</b> For Compartmental Candidate</td></tr>
                <tr><td style='border:1px solid #000; padding:3px;'><b>X</b> For Unsuccessful Candidate</td></tr>
                <tr><td style='border:1px solid #000; padding:3px;'><b>FM:</b> Full Marks | <b>MO:</b> Marks Obtained | <b>HM:</b> Highest Marks</td></tr>
            </tbody>
        </table>";
    }

    private function buildAttendanceTable(Student $student, ReportCardSetup $setup): string
    {
        $classId = $student->currentClassId();
        $sectionId = $student->currentSectionId();

        $attendanceQuery = \App\Models\StudentAttendance::where('student_id', $student->id)
            ->where('school_class_id', $classId)
            ->where('section_id', $sectionId);

        $totalDays = (clone $attendanceQuery)->count();
        $presentDays = (clone $attendanceQuery)->where('status', 'Present')->count();
        $attendancePercentage = $totalDays > 0 ? $this->formatMarks(($presentDays / $totalDays) * 100, $setup) : '0';

        return "
        <table class='attendance-table' style='width:100%; border-collapse:collapse; font-size:11px; border:1px solid #000;'>
            <thead>
                <tr><th colspan='2' style='background:#f0f0f0; border:1px solid #000; padding:4px;'>ATTENDANCE</th></tr>
            </thead>
            <tbody>
                <tr><td style='border:1px solid #000; padding:3px; font-weight:bold; width:40%;'>Total Days</td><td style='border:1px solid #000; padding:3px;'>{$totalDays}</td></tr>
                <tr><td style='border:1px solid #000; padding:3px; font-weight:bold;'>Present Days</td><td style='border:1px solid #000; padding:3px;'>{$presentDays}</td></tr>
                <tr><td style='border:1px solid #000; padding:3px; font-weight:bold;'>Percentage</td><td style='border:1px solid #000; padding:3px;'>{$attendancePercentage}%</td></tr>
            </tbody>
        </table>";
    }
}
