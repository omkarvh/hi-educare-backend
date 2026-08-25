<?php

namespace App\Http\Controllers\School\Reports;

use App\Http\Controllers\Controller;
use App\Models\Exam;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\ExamMark;
use App\Models\AcademicSession;
use Illuminate\Http\Request;
use Barryvdh\DomPDF\Facade\Pdf;
use Rap2hpoutre\FastExcel\FastExcel;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class AcademicsReportController extends Controller
{
    /**
     * Exam Marks Report (Tabulation Register)
     */
    public function examMarksReport(Request $request)
    {
        $exams = Exam::where('school_id', auth()->user()->school_id)
            ->forSession(\App\Support\AcademicContext::effectiveId())
            ->get();
        $classes = SchoolClass::orderedByLevel()->get();
        $reportData = null;

        if ($request->has('filter')) {
            $request->validate([
                'exam_id' => 'required|exists:exams,id',
                'class_id' => 'required|exists:school_classes,id',
                'section_id' => 'required|exists:sections,id',
            ]);

            $reportData = $this->getExamMarksData($request);
        }

        return view('school.reports.academics.exam_marks_report', compact('reportData', 'exams', 'classes'));
    }

    /**
     * Export Exam Marks Report to PDF
     */
    public function exportExamMarksReport(Request $request)
    {
        try {
            $reportData = $this->getExamMarksData($request);
            $exam = Exam::find($request->exam_id);
            $class = SchoolClass::find($request->class_id);
            $section = \App\Models\Section::find($request->section_id);

            $examName = $exam?->name ?? 'N/A';
            $className = $class?->name ?? 'N/A';
            $sectionName = $section?->name ?? 'N/A';

            $dataForPdf = [
                'reportData' => $reportData,
                'examName' => $examName,
                'className' => $className,
                'sectionName' => $sectionName,
            ];

            $pdf = Pdf::loadView('school.reports.exports.exam_marks_report_pdf', $dataForPdf)->setPaper('a4', 'landscape');
            return $pdf->download('exam-marks-report-' . $examName . '.pdf');
        } catch (\Exception $e) {
            Log::error('Report: Failed to export exam marks report PDF.', ['error' => $e->getMessage()]);
            return back()->with('error', 'Failed to generate the PDF report. Please try again.');
        }
    }

    /**
     * Export Exam Marks Report to Excel
     */
    public function exportExamMarksReportExcel(Request $request)
    {
        try {
            $reportData = $this->getExamMarksData($request);
            $examName = Exam::find($request->exam_id)?->name ?? 'N/A';

            $dataForExcel = $reportData['results']->map(function ($data) use ($reportData) {
                $row = [
                    'Rank' => $data->rank,
                    'Roll No' => $data->student->roll_no,
                    'Student Name' => $data->student->fullName,
                ];

                foreach ($reportData['subjects'] as $subject) {
                    $row[$subject->name] = $data->marks[$subject->id] ?? '-';
                }

                $row['Total Obtained'] = $data->total_obtained;
                $row['Total Max'] = $data->total_max;
                $row['Percentage (%)'] = $data->percentage;

                return $row;
            });

            return (new FastExcel($dataForExcel))->download('exam-marks-report-' . $examName . '.xlsx');
        } catch (\Exception $e) {
            Log::error('Report: Failed to export exam marks report Excel.', ['error' => $e->getMessage()]);
            return back()->with('error', 'Failed to generate the Excel report. Please try again.');
        }
    }

    /**
     * Private helper to get and process exam marks data
     */
    private function getExamMarksData(Request $request)
    {
        $currentSessionId = app(\App\Services\Academic\AcademicYearService::class)->currentId();

        // 1. Get subjects for the class
        $subjects = SchoolClass::find($request->class_id)?->subjects() ?? collect();
        if ($subjects instanceof \Illuminate\Database\Eloquent\Relations\Relation) {
            $subjects = $subjects->get();
        }

        // 2. Everyone on that section's register for the session being reported — an
        //    exam report for a past year must include the students who sat the exam,
        //    all of whom have since been promoted out of that year.
        $enr = Student::ENROLLMENT_ALIAS;

        $students = Student::onRegister($currentSessionId)
            ->withoutExited()
            ->where("{$enr}.school_class_id", $request->input('class_id'))
            ->where("{$enr}.section_id", $request->input('section_id'))
            ->orderByRaw('CAST(students.roll_no AS UNSIGNED), students.roll_no')
            ->get();

        // 3. Get all relevant mark distributions (max marks)
        $distributions = \App\Models\ExamMarkDistribution::where('exam_id', $request->exam_id)
            ->where('school_class_id', $request->class_id)
            ->select('subject_id', DB::raw('SUM(max_marks) as total_max_marks'))
            ->groupBy('subject_id')
            ->get()->keyBy('subject_id');

        // 4. Get all student marks in one query
        $allMarks = ExamMark::whereIn('student_id', $students->pluck('id'))
            ->whereHas('distribution', fn($q) => $q->where('exam_id', $request->exam_id))
            ->with('distribution:id,subject_id')
            ->get();

        // 5. Process and structure the data
        $processedData = $students->map(function ($student) use ($subjects, $allMarks, $distributions) {
            $studentMarks = $allMarks->where('student_id', $student->id);
            $marksBySubject = [];
            $totalMarksObtained = 0;

            foreach ($subjects as $subject) {
                $subjectMarks = $studentMarks->filter(fn($m) => $m->distribution->subject_id == $subject->id);
                $obtained = $subjectMarks->sum('marks_obtained');
                $marksBySubject[$subject->id] = $obtained;
                $totalMarksObtained += $obtained;
            }

            $totalMaxMarks = $distributions->sum('total_max_marks');
            $percentage = ($totalMaxMarks > 0) ? ($totalMarksObtained / $totalMaxMarks) * 100 : 0;

            return (object)[
                'student' => $student,
                'marks' => $marksBySubject,
                'total_obtained' => $totalMarksObtained,
                'total_max' => $totalMaxMarks,
                'percentage' => round($percentage, 2),
            ];
        });

        // 6. Rank the students
        $rankedData = $processedData->sortByDesc('percentage')->values();
        $rank = 0;
        $last_percentage = -1;
        foreach ($rankedData as $index => $data) {
            if ($data->percentage != $last_percentage) {
                $rank = $index + 1;
            }
            $data->rank = $rank;
            $last_percentage = $data->percentage;
        }

        return [
            'results' => $rankedData,
            'subjects' => $subjects,
            'distributions' => $distributions,
        ];
    }
    /**
     * Student Progress Report
     */
    public function studentProgressReport(Request $request)
    {
        $sessions = AcademicSession::where('school_id', auth()->user()->school_id)->get();
        $reportData = null;
        $selectedStudent = null;

        if ($request->has('filter')) {
            $request->validate([
                'academic_session_id' => 'required|exists:academic_sessions,id',
                'student_id' => 'required|exists:students,id',
            ]);

            $selectedStudent = Student::find($request->student_id);
            if (!$selectedStudent) {
                return back()->with('error', 'Student not found.');
            }
            $reportData = $this->getStudentProgressData($request);
        }

        return view('school.reports.academics.student_progress_report', compact('reportData', 'sessions', 'selectedStudent'));
    }

    /**
     * Export Student Progress Report to PDF
     */
    public function exportStudentProgressReport(Request $request)
    {
        try {
            $reportData = $this->getStudentProgressData($request);

            $pdf = Pdf::loadView('school.reports.exports.student_progress_report_pdf', [
                'reportData' => $reportData
            ]);
            return $pdf->download('student-progress-report-' . $reportData['student']->admission_no . '.pdf');
        } catch (\Exception $e) {
            Log::error('Report: Failed to export student progress report PDF.', ['error' => $e->getMessage()]);
            return back()->with('error', 'Failed to generate the PDF report. Please try again.');
        }
    }


    /**
     * Private helper to get student progress data
     */
    private function getStudentProgressData(Request $request)
    {
        $student = Student::with(['sessions.schoolClass', 'sessions.section'])->findOrFail($request->student_id);

        // Get all exams for the selected session
        $exams = Exam::where('academic_session_id', $request->academic_session_id)->get();

        $progress = $exams->map(function ($exam) use ($student) {
            $marks = ExamMark::where('student_id', $student->id)
                ->whereHas('distribution', fn($q) => $q->where('exam_id', $exam->id))
                ->get();

            $distributions = \App\Models\ExamMarkDistribution::where('exam_id', $exam->id)
                ->where('school_class_id', $student->sessions->first()->school_class_id)
                ->get();

            $totalObtained = $marks->sum('marks_obtained');
            $totalMax = $distributions->sum('max_marks');
            $percentage = ($totalMax > 0) ? round(($totalObtained / $totalMax) * 100, 2) : 0;

            return (object)[
                'exam_name' => $exam->name,
                'total_obtained' => $totalObtained,
                'total_max' => $totalMax,
                'percentage' => $percentage,
            ];
        })->filter(fn($item) => $item->total_max > 0); // Only include exams where marks were set up

        // Prepare data for the chart
        $chartData = [
            'labels' => $progress->pluck('exam_name'),
            'data' => $progress->pluck('percentage'),
        ];

        return [
            'student' => $student,
            'progress' => $progress,
            'chartData' => $chartData,
            'session' => AcademicSession::find($request->academic_session_id),
            'session_name' => AcademicSession::find($request->academic_session_id)?->name ?? 'N/A',
        ];
    }

// ... Add these methods inside the AcademicsReportController class ...

    /**
     * Class Performance Summary Report
     */
    public function classPerformanceSummary(Request $request)
    {
        $exams = Exam::where('school_id', auth()->user()->school_id)
            ->forSession(\App\Support\AcademicContext::effectiveId())
            ->get();
        $classes = SchoolClass::orderedByLevel()->get();
        $reportData = null;

        if ($request->has('filter')) {
            $request->validate([
                'exam_id' => 'required|exists:exams,id',
                'class_id' => 'required|exists:school_classes,id',
                'section_id' => 'required|exists:sections,id',
            ]);

            $reportData = $this->getClassPerformanceData($request);
        }

        return view('school.reports.academics.class_performance_summary', compact('reportData', 'exams', 'classes'));
    }

    /**
     * Export Class Performance Summary to PDF
     */
    public function exportClassPerformanceSummary(Request $request)
    {
        try {
            $reportData = $this->getClassPerformanceData($request);
            $exam = Exam::find($request->exam_id);
            $class = SchoolClass::find($request->class_id);
            $section = \App\Models\Section::find($request->section_id);

            $examName = $exam?->name ?? 'N/A';
            $className = $class?->name ?? 'N/A';
            $sectionName = $section?->name ?? 'N/A';

            $dataForPdf = [
                'reportData' => $reportData,
                'examName' => $examName,
                'className' => $className,
                'sectionName' => $sectionName,
            ];

            $pdf = Pdf::loadView('school.reports.exports.class_performance_summary_pdf', $dataForPdf);
            return $pdf->download('class-performance-summary-' . $examName . '.pdf');
        } catch (\Exception $e) {
            Log::error('Report: Failed to export class performance summary PDF.', ['error' => $e->getMessage()]);
            return back()->with('error', 'Failed to generate the PDF report. Please try again.');
        }
    }

    /**
     * Export Class Performance Summary to Excel
     */
    public function exportClassPerformanceSummaryExcel(Request $request)
    {
        try {
            $reportData = $this->getClassPerformanceData($request);
            $examName = Exam::find($request->exam_id)?->name ?? 'N/A';

            $dataForExcel = $reportData->map(function ($item) {
                return [
                    term('subject') => $item->subject_name,
                    'Students Appeared' => $item->students_appeared,
                    'Students Passed' => $item->students_passed,
                    'Students Failed' => $item->students_failed,
                    'Pass Percentage (%)' => $item->pass_percentage,
                    'Average Score (%)' => $item->average_score,
                ];
            });

            return (new FastExcel($dataForExcel))->download('class-performance-summary-' . $examName . '.xlsx');
        } catch (\Exception $e) {
            Log::error('Report: Failed to export class performance summary Excel.', ['error' => $e->getMessage()]);
            return back()->with('error', 'Failed to generate the Excel report. Please try again.');
        }
    }

    /**
     * Private helper to get and process class performance data
     */
    private function getClassPerformanceData(Request $request)
    {
        $currentSessionId = app(\App\Services\Academic\AcademicYearService::class)->currentId();

        // Reuse the detailed data fetching from the previous report
        $examData = $this->getExamMarksData($request);
        $students = $examData['results'];
        $subjects = $examData['subjects'];
        $distributions = $examData['distributions'];

        if ($students->isEmpty()) {
            return collect(); // Return empty collection if no students
        }

        $summary = $subjects->map(function ($subject) use ($students, $distributions) {
            $subjectId = $subject->id;
            $maxMarks = $distributions->get($subjectId)->total_max_marks ?? 0;

            // Calculate total passing marks for the subject
            $passingMarks = \App\Models\ExamMarkDistribution::where('exam_id', request('exam_id'))
                ->where('school_class_id', request('class_id'))
                ->where('subject_id', $subjectId)
                ->sum('passing_marks');

            $studentsAppeared = 0;
            $studentsPassed = 0;
            $totalPercentageSum = 0;

            foreach ($students as $student) {
                if (isset($student->marks[$subjectId])) {
                    $studentsAppeared++;
                    $obtainedMarks = $student->marks[$subjectId];

                    if ($maxMarks > 0) {
                        $totalPercentageSum += ($obtainedMarks / $maxMarks) * 100;
                    }

                    if ($obtainedMarks >= $passingMarks) {
                        $studentsPassed++;
                    }
                }
            }

            return (object)[
                'subject_name' => $subject->name,
                'students_appeared' => $studentsAppeared,
                'students_passed' => $studentsPassed,
                'students_failed' => $studentsAppeared - $studentsPassed,
                'pass_percentage' => ($studentsAppeared > 0) ? round(($studentsPassed / $studentsAppeared) * 100, 2) : 0,
                'average_score' => ($studentsAppeared > 0) ? round($totalPercentageSum / $studentsAppeared, 2) : 0,
            ];
        });

        return $summary;
    }

    // =========================================================================
    // NEW: CONSOLIDATED CLASS PERFORMANCE REPORT (BASED ON REPORT CARD SETUPS)
    // =========================================================================

    /**
     * Consolidated Class Performance Summary Report
     * Views performance aggregated across a Report Card Setup (merging multiple exams by weightage)
     */
    public function consolidatedPerformanceSummary(Request $request)
    {
        $setups = \App\Models\ReportCardSetup::where('school_id', auth()->user()->school_id)->get();
        $classes = SchoolClass::orderedByLevel()->get();
        $reportData = null;
        $studentResults = null;
        $subjects = null;

        if ($request->has('filter')) {
            $request->validate([
                'setup_id' => 'required|exists:report_card_setups,id',
                'class_id' => 'required|exists:school_classes,id',
                'section_id' => 'required|exists:sections,id',
            ]);

            $data = $this->getConsolidatedPerformanceData($request);
            $reportData = $data['summary'];
            $studentResults = $data['studentResults'];
            $subjects = $data['subjects'];
        }

        return view('school.reports.academics.consolidated_performance_summary', compact('reportData', 'studentResults', 'subjects', 'setups', 'classes'));
    }

    /**
     * Export Consolidated Class Performance Summary to PDF
     */
    public function exportConsolidatedPerformanceSummary(Request $request)
    {
        try {
            $data = $this->getConsolidatedPerformanceData($request);
            $reportData = $data['summary'];
            $studentResults = $data['studentResults'];
            $subjects = $data['subjects'];

            $setup = \App\Models\ReportCardSetup::find($request->setup_id);
            $class = SchoolClass::find($request->class_id);
            $section = \App\Models\Section::find($request->section_id);

            $setupName = $setup?->name ?? 'N/A';
            $className = $class?->name ?? 'N/A';
            $sectionName = $section?->name ?? 'N/A';

            $dataForPdf = [
                'reportData' => $reportData,
                'studentResults' => $studentResults,
                'subjects' => $subjects,
                'setupName' => $setupName,
                'className' => $className,
                'sectionName' => $sectionName,
            ];

            $pdf = Pdf::loadView('school.reports.exports.consolidated_performance_summary_pdf', $dataForPdf);
            return $pdf->download('consolidated-performance-summary-' . $setupName . '.pdf');
        } catch (\Exception $e) {
            Log::error('Report: Failed to export consolidated performance summary PDF.', ['error' => $e->getMessage()]);
            return back()->with('error', 'Failed to generate the PDF report. Please try again.');
        }
    }

    /**
     * Export Consolidated Class Performance Summary to Excel
     */
    public function exportConsolidatedPerformanceSummaryExcel(Request $request)
    {
        try {
            $data = $this->getConsolidatedPerformanceData($request);
            $setupName = \App\Models\ReportCardSetup::find($request->setup_id)?->name ?? 'N/A';

            // Export detailed student results
            $dataForExcel = $data['studentResults']->map(function ($student) use ($data) {
                $row = [
                    'Admission No' => $student->admission_no,
                    'Student Name' => $student->name,
                ];

                foreach ($data['subjects'] as $subject) {
                    $row[$subject->name . ' (Max: ' . $student->subject_marks[$subject->id]['max'] . ')'] = $student->subject_marks[$subject->id]['obtained'];
                }

                $row['Total Obtained'] = $student->total_obtained;
                $row['Total Max'] = $student->total_max;
                $row['Percentage (%)'] = $student->percentage;
                $row['Result'] = $student->result;

                return $row;
            });

            return (new FastExcel($dataForExcel))->download('consolidated-performance-student-details-' . $setupName . '.xlsx');
        } catch (\Exception $e) {
            Log::error('Report: Failed to export consolidated performance summary Excel.', ['error' => $e->getMessage()]);
            return back()->with('error', 'Failed to generate the Excel report. Please try again.');
        }
    }

    /**
     * Private helper to aggregate mark data across multiple exams based on Setup weightages.
     * Replicates the complex merging logic of a Marksheet, but aggregated at the Class/Subject level.
     */
    private function getConsolidatedPerformanceData(Request $request)
    {
        $setup = \App\Models\ReportCardSetup::with('exams')->find($request->setup_id);
        $classId = $request->class_id;
        $sectionId = $request->section_id;

        // 1. Get subjects for the class
        $subjects = SchoolClass::find($classId)?->subjects() ?? collect();
        if ($subjects instanceof \Illuminate\Database\Eloquent\Relations\Relation) {
            $subjects = $subjects->get();
        }

        // 2. The section's register for the session being reported — see above.
        $currentSessionId = app(\App\Services\Academic\AcademicYearService::class)->currentId();
        $enr = Student::ENROLLMENT_ALIAS;

        $students = Student::onRegister($currentSessionId)
            ->withoutExited()
            ->where("{$enr}.school_class_id", $classId)
            ->where("{$enr}.section_id", $sectionId)
            ->get();

        if ($students->isEmpty() || $subjects->isEmpty() || $setup->exams->isEmpty()) {
            return ['summary' => collect(), 'studentResults' => collect(), 'subjects' => collect()];
        }

        // 3. Pre-fetch all marks and distributions for these exams/students
        $examIds = $setup->exams->pluck('id');
        $allMarks = ExamMark::whereIn('student_id', $students->pluck('id'))
            ->whereHas('distribution', fn($q) => $q->whereIn('exam_id', $examIds))
            ->with('distribution')
            ->get();

        $allDistributions = \App\Models\ExamMarkDistribution::whereIn('exam_id', $examIds)
            ->where('school_class_id', $classId)
            ->get();

        // 4. Calculate aggregated metrics per Subject
        $summary = $subjects->map(function ($subject) use ($students, $setup, $allMarks, $allDistributions) {

            // Calculate consolidated Max Marks and Passing Marks for this subject based on weightages
            $consolidatedMaxMarks = 0;
            $consolidatedPassingMarks = 0;

            foreach ($setup->exams as $exam) {
                // Determine weightage multiplier (e.g. 50% = 0.5)
                $weightage = $exam->pivot->weightage;
                $multiplier = $weightage ? ($weightage / 100) : (($exam->weightage ?? 100) / 100);

                // Get the distribution max marks specifically for this exam/subject pair
                $examMaxMarks = $allDistributions->where('exam_id', $exam->id)->where('subject_id', $subject->id)->sum('max_marks');
                $examPassingMarks = $allDistributions->where('exam_id', $exam->id)->where('subject_id', $subject->id)->sum('passing_marks');

                $consolidatedMaxMarks += ($examMaxMarks * $multiplier);
                $consolidatedPassingMarks += ($examPassingMarks * $multiplier);
            }

            $studentsAppeared = 0;
            $studentsPassed = 0;
            $totalPercentageSum = 0;

            // Analyze each student's consolidated score for this subject
            foreach ($students as $student) {
                $studentSubjectMarks = $allMarks->where('student_id', $student->id)
                    ->filter(fn($m) => $m->distribution->subject_id == $subject->id);

                if ($studentSubjectMarks->isNotEmpty()) {
                    $studentsAppeared++;

                    // Apply weightage logic exactly like MarkSheetService does
                    $dynamicObtained = 0;
                    foreach ($setup->exams as $exam) {
                        $weightage = $exam->pivot->weightage;
                        $multiplier = $weightage ? ($weightage / 100) : (($exam->weightage ?? 100) / 100);

                        $termObtained = $studentSubjectMarks->where('distribution.exam_id', $exam->id)->sum('marks_obtained');
                        $dynamicObtained += ($termObtained * $multiplier);
                    }

                    if ($consolidatedMaxMarks > 0) {
                        $totalPercentageSum += ($dynamicObtained / $consolidatedMaxMarks) * 100;
                    }

                    if ($dynamicObtained >= $consolidatedPassingMarks) {
                        $studentsPassed++;
                    }
                }
            }

            return (object)[
                'subject_name' => $subject->name,
                'students_appeared' => $studentsAppeared,
                'students_passed' => $studentsPassed,
                'students_failed' => $studentsAppeared - $studentsPassed,
                'pass_percentage' => ($studentsAppeared > 0) ? round(($studentsPassed / $studentsAppeared) * 100, 2) : 0,
                'average_score' => ($studentsAppeared > 0) ? round($totalPercentageSum / $studentsAppeared, 2) : 0,
            ];
        });

        // 5. Calculate detailed student results
        $studentResults = $students->map(function ($student) use ($subjects, $setup, $allMarks, $allDistributions) {
            $studentTotalMarks = 0;
            $studentMaxMarks = 0;
            $studentPass = true;
            $subjectMarks = [];

            foreach ($subjects as $subject) {
                // Calculate consolidated Max Marks and Passing Marks for this subject
                $consolidatedMaxMarks = 0;
                $consolidatedPassingMarks = 0;
                $dynamicObtained = 0;

                $studentSubjectMarks = $allMarks->where('student_id', $student->id)
                    ->filter(fn($m) => $m->distribution->subject_id == $subject->id);

                $appeared = $studentSubjectMarks->isNotEmpty();

                foreach ($setup->exams as $exam) {
                    $weightage = $exam->pivot->weightage;
                    $multiplier = $weightage ? ($weightage / 100) : (($exam->weightage ?? 100) / 100);

                    $examMaxMarks = $allDistributions->where('exam_id', $exam->id)->where('subject_id', $subject->id)->sum('max_marks');
                    $examPassingMarks = $allDistributions->where('exam_id', $exam->id)->where('subject_id', $subject->id)->sum('passing_marks');

                    $consolidatedMaxMarks += ($examMaxMarks * $multiplier);
                    $consolidatedPassingMarks += ($examPassingMarks * $multiplier);

                    $termObtained = $studentSubjectMarks->where('distribution.exam_id', $exam->id)->sum('marks_obtained');
                    $dynamicObtained += ($termObtained * $multiplier);
                }

                $subjectPass = $dynamicObtained >= $consolidatedPassingMarks;

                // Assuming students must pass all subjects they appear for
                if ($appeared && !$subjectPass) {
                    $studentPass = false;
                }

                $subjectMarks[$subject->id] = [
                    'obtained' => $appeared ? round($dynamicObtained, 2) : 'N/A',
                    'max' => round($consolidatedMaxMarks, 2),
                    'pass' => $subjectPass,
                    'appeared' => $appeared
                ];

                if ($appeared) {
                    $studentTotalMarks += $dynamicObtained;
                    $studentMaxMarks += $consolidatedMaxMarks;
                }
            }

            if ($studentTotalMarks == 0 && $studentMaxMarks == 0) {
                $studentPass = false;
            }

            return (object)[
                'student_id' => $student->id,
                'name' => $student->first_name . ' ' . $student->last_name,
                'admission_no' => $student->admission_no,
                'subject_marks' => $subjectMarks,
                'total_obtained' => round($studentTotalMarks, 2),
                'total_max' => round($studentMaxMarks, 2),
                'percentage' => $studentMaxMarks > 0 ? round(($studentTotalMarks / $studentMaxMarks) * 100, 2) : 0,
                'result' => $studentPass ? 'Pass' : 'Fail'
            ];
        });

        return [
            'summary' => $summary,
            'studentResults' => $studentResults,
            'subjects' => $subjects
        ];
    }
}
