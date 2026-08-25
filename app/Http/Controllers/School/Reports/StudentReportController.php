<?php

namespace App\Http\Controllers\School\Reports;

use App\Http\Controllers\Controller;
use App\Models\SchoolClass;
use App\Models\StudentCategory;
use App\Models\Student;
use App\Models\AcademicSession;
use Illuminate\Http\Request;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class StudentReportController extends Controller
{
    /**
     * Student List Report
     */
    public function studentListReport(Request $request)
    {
        $classes = SchoolClass::orderedByLevel()->get();
        $categories = StudentCategory::where('school_id', auth()->user()->school_id)->get();
        $reportData = null;

        if ($request->has('filter')) {
            $students = $this->getStudentListData($request);
            $reportData = ['students' => $students];
        }

        return view('school.reports.student-info.student_list_report', compact('reportData', 'classes', 'categories'));
    }

    /**
     * Export Student List Report to PDF
     */
    public function exportStudentListReport(Request $request)
    {
        try {
            $students = $this->getStudentListData($request);

            $dataForPdf = [
                'students' => $students,
                'filters' => $request->all(),
                'className' => $request->filled('class_id') ? SchoolClass::find($request->class_id)?->name ?? 'N/A' : 'All',
                'sectionName' => $request->filled('section_id') ? \App\Models\Section::find($request->section_id)?->name ?? 'N/A' : 'All',
            ];

            $pdf = Pdf::loadView('school.reports.exports.student_list_report_pdf', $dataForPdf)->setPaper('a4', 'landscape');
            return $pdf->download('student-list-report-' . now()->format('Y-m-d') . '.pdf');
        } catch (\Exception $e) {
            Log::error('Report: Failed to export student list report PDF.', ['error' => $e->getMessage()]);
            return back()->with('error', 'Failed to generate the PDF report. Please try again.');
        }
    }

    /**
     * Private helper to get filtered student list
     */
    private function getStudentListData(Request $request)
    {
        $enr = Student::ENROLLMENT_ALIAS;

        // Report the REGISTER of the session being viewed. `students.status` is a fact
        // about TODAY, so filtering on it erased leavers and passed-out batches from
        // the reports of years they actually studied in.
        // Constrain the eager-loaded enrolment to the session being reported. The view
        // renders `sessions->first()`, and a promoted student has a row for EVERY year
        // they attended — unconstrained, `first()` would print some other year's class.
        $sessionId = \App\Support\AcademicContext::effectiveId();

        return Student::onRegister()
            ->withoutExited()
            ->where('students.school_id', auth()->user()->school_id)
            ->with([
                'studentCategory',
                'sessions' => fn ($q) => $q->where('academic_session_id', $sessionId)
                    ->with(['schoolClass', 'section']),
            ])
            // Filter by the class/section they held in THAT session
            ->when($request->filled('class_id'), fn ($q) => $q->where("{$enr}.school_class_id", $request->class_id))
            ->when($request->filled('section_id'), fn ($q) => $q->where("{$enr}.section_id", $request->section_id))
            // Filter by category
            ->when($request->filled('student_category_id'), function ($q) use ($request) {
                $q->where('student_category_id', $request->student_category_id);
            })
            // Filter by gender
            ->when($request->filled('gender'), function ($q) use ($request) {
                $q->where('gender', $request->gender);
            })
            ->orderByRaw('CAST(roll_no AS UNSIGNED), roll_no')
            ->get();
    }
    /**
     * Student Attendance Percentage Report
     */
    public function attendancePercentageReport(Request $request)
    {
        $classes = SchoolClass::orderedByLevel()->get();
        $reportData = null;

        if ($request->has('filter')) {
            $request->validate([
                'class_id' => 'required|exists:school_classes,id',
                'section_id' => 'required|exists:sections,id',
            ]);

            $reportData = $this->getAttendancePercentageData($request);
        }

        return view('school.reports.student-info.attendance_percentage_report', compact('reportData', 'classes'));
    }

    /**
     * Export Student Attendance Percentage Report to PDF
     */
    public function exportAttendancePercentageReport(Request $request)
    {
        try {
            $reportData = $this->getAttendancePercentageData($request);
            $class = SchoolClass::find($request->class_id);
            $section = \App\Models\Section::find($request->section_id);

            $dataForPdf = [
                'reportData' => $reportData,
                'filters' => $request->all(),
                'className' => $class?->name ?? 'N/A',
                'sectionName' => $section?->name ?? 'N/A',
            ];

            $pdf = Pdf::loadView('school.reports.exports.attendance_percentage_report_pdf', $dataForPdf);
            return $pdf->download('attendance-percentage-report-' . now()->format('Y-m-d') . '.pdf');
        } catch (\Exception $e) {
            Log::error('Report: Failed to export attendance percentage report PDF.', ['error' => $e->getMessage()]);
            return back()->with('error', 'Failed to generate the PDF report. Please try again.');
        }
    }

    /**
     * Private helper to get attendance percentage data
     */
    private function getAttendancePercentageData(Request $request)
    {
        $enr = Student::ENROLLMENT_ALIAS;

        // 1. Everyone on that section's register for the session being viewed — a past
        //    year's attendance percentages must include the students who have since
        //    been promoted out of it, which is all of them.
        $students = Student::onRegister()
            ->withoutExited()
            ->where("{$enr}.school_class_id", $request->class_id)
            ->where("{$enr}.section_id", $request->section_id)
            ->get();

        if ($students->isEmpty()) {
            return ['results' => collect(), 'total_working_days' => 0];
        }

        // 2. Determine total working days by finding unique attendance dates for that section
        $totalWorkingDays = \App\Models\StudentAttendance::where('school_class_id', $request->class_id)
            ->where('section_id', $request->section_id)
            ->distinct('attendance_date')
            ->count('attendance_date');

        if ($totalWorkingDays == 0) {
            return ['results' => collect(), 'total_working_days' => 0];
        }

        // 3. Get all attendance records for these students in one query
        $allAttendance = \App\Models\StudentAttendance::whereIn('student_id', $students->pluck('id'))
            ->whereIn('status', ['Present', 'Late', 'Half Day']) // Define what counts as "present"
            ->select('student_id', DB::raw('count(*) as present_days'))
            ->groupBy('student_id')
            ->get()->keyBy('student_id');

        // 4. Calculate percentage for each student
        $results = $students->map(function ($student) use ($totalWorkingDays, $allAttendance) {
            $presentDays = $allAttendance->get($student->id)->present_days ?? 0;
            $percentage = round(($presentDays / $totalWorkingDays) * 100, 2);

            return (object)[
                'student' => $student,
                'present_days' => $presentDays,
                'percentage' => $percentage,
            ];
        });

        return ['results' => $results, 'total_working_days' => $totalWorkingDays];
    }

    /**
     * ==========================================
     * Admission Report Methods
     * ==========================================
     */

    public function admissionReport(Request $request)
    {
        $classes = SchoolClass::orderedByLevel()->get();
        $reportData = null;

        if ($request->has('filter')) {
            $students = $this->getAdmissionReportData($request);
            $reportData = ['students' => $students];
        }

        return view('school.reports.student-info.admission_report', compact('reportData', 'classes'));
    }

    public function exportAdmissionReport(Request $request)
    {
        try {
            $students = $this->getAdmissionReportData($request);
            
            $className = $request->filled('class_id') ? SchoolClass::find($request->class_id)?->name ?? 'All' : 'All';
            $sectionName = $request->filled('section_id') ? \App\Models\Section::find($request->section_id)?->name ?? 'All' : 'All';

            $dataForPdf = [
                'students' => $students,
                'filters' => $request->all(),
                'className' => $className,
                'sectionName' => $sectionName,
            ];

            $pdf = Pdf::loadView('school.reports.exports.admission_report_pdf', $dataForPdf)->setPaper('a4', 'landscape');
            return $pdf->download('admission-report-' . now()->format('Y-m-d') . '.pdf');
        } catch (\Exception $e) {
            Log::error('Report: Failed to export admission report PDF.', ['error' => $e->getMessage()]);
            return back()->with('error', 'Failed to generate the PDF report. Please try again.');
        }
    }

    public function exportAdmissionReportExcel(Request $request)
    {
        $students = $this->getAdmissionReportData($request);

        $filename = "admission_report_" . date('Y_m_d_H_i_s') . ".csv";
        $headers = [
            "Content-type"        => "text/csv",
            "Content-Disposition" => "attachment; filename=$filename",
            "Pragma"              => "no-cache",
            "Cache-Control"       => "must-revalidate, post-check=0, pre-check=0",
            "Expires"             => "0"
        ];

        $columns = ['Admission Date', 'Admission No', 'Student Name', 'Class (Section)', 'Gender', 'Category', 'Guardian Phone'];

        $callback = function () use ($students, $columns) {
            $file = fopen('php://output', 'w');
            fputcsv($file, $columns);

            foreach ($students as $student) {
                $className = $student->sessions->first()?->schoolClass?->name ?? 'N/A';
                $sectionName = $student->sessions->first()?->section?->name ?? 'N/A';

                fputcsv($file, [
                    $student->admission_date ? $student->admission_date->format('Y-m-d') : 'N/A',
                    $student->admission_no ?? 'N/A',
                    $student->first_name . ' ' . $student->last_name,
                    "$className ($sectionName)",
                    $student->gender,
                    $student->studentCategory->name ?? 'N/A',
                    $student->guardian_phone ?? $student->father_phone ?? 'N/A',
                ]);
            }

            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    private function getAdmissionReportData(Request $request)
    {
        $currentSessionId = app(\App\Services\Academic\AcademicYearService::class)->currentId();

        return Student::query()
            ->where('school_id', auth()->user()->school_id)
            ->with(['studentCategory', 'sessions' => function($q) use ($currentSessionId) {
                $q->where('academic_session_id', $currentSessionId)->with(['schoolClass', 'section']);
            }])
            ->whereHas('sessions', function ($query) use ($request, $currentSessionId) {
                $query->where('academic_session_id', $currentSessionId)
                    ->when($request->filled('class_id'), function ($q) use ($request) {
                        $q->where('school_class_id', $request->class_id);
                    })
                    ->when($request->filled('section_id'), function ($q) use ($request) {
                        $q->where('section_id', $request->section_id);
                    });
            })
            // Filter by admission date
            ->when($request->filled('start_date'), function ($q) use ($request) {
                $q->whereDate('admission_date', '>=', $request->start_date);
            })
            ->when($request->filled('end_date'), function ($q) use ($request) {
                $q->whereDate('admission_date', '<=', $request->end_date);
            })
            // Filter by gender
            ->when($request->filled('gender'), function ($q) use ($request) {
                $q->where('gender', $request->gender);
            })
            ->orderBy('admission_date', 'desc')
            ->get();
    }

    /**
     * ==========================================
     * Total Strength Report
     * ==========================================
     */
    public function totalStrengthReport(Request $request)
    {
        $reportData = $this->getTotalStrengthData();
        return view('school.reports.student-info.total_strength_report', compact('reportData'));
    }

    public function exportTotalStrengthReport(Request $request)
    {
        try {
            $reportData = $this->getTotalStrengthData();
            $pdf = Pdf::loadView('school.reports.exports.total_strength_report_pdf', compact('reportData'))->setPaper('a4', 'landscape');
            return $pdf->download('total-strength-report-' . now()->format('Y-m-d') . '.pdf');
        } catch (\Exception $e) {
            Log::error('Report: Failed to export total strength report PDF.', ['error' => $e->getMessage()]);
            return back()->with('error', 'Failed to generate the PDF report. Please try again.');
        }
    }

    private function getTotalStrengthData()
    {
        $currentSessionId = app(\App\Services\Academic\AcademicYearService::class)->currentId();
        $schoolId = auth()->user()->school_id;

        // Fetch all categories for this school to build dynamic columns
        $categories = StudentCategory::where('school_id', $schoolId)->get();

        // Religions present on the register of the session being reported — the dynamic
        // columns must match the students the report actually lists.
        //
        // whereOnRegister (predicate) not onRegister (join): the joined scope's
        // `select students.*` would make DISTINCT operate over every column, returning
        // one row per student instead of one per religion.
        $religions = Student::whereOnRegister($currentSessionId)
            ->whereNotExited($currentSessionId)
            ->where('school_id', $schoolId)
            ->whereNotNull('religion')
            ->where('religion', '!=', '')
            ->distinct()
            ->pluck('religion');

        // The full register of the session being reported — a class-strength report
        // for a past year must count everyone who was in it, not just whoever is
        // still on the roll today.
        $students = Student::onRegister($currentSessionId)
            ->withoutExited()
            ->where('students.school_id', $schoolId)
            ->with(['studentCategory', 'sessions' => function($q) use ($currentSessionId) {
                $q->where('academic_session_id', $currentSessionId)->with(['schoolClass', 'section']);
            }])
            ->get();

        $strength = [];
        $grandTotals = [
            'boys' => 0, 'girls' => 0, 'total' => 0, 'categories' => [], 'religions' => []
        ];

        foreach($categories as $cat) {
            $grandTotals['categories'][$cat->id] = 0;
        }
        foreach($religions as $rel) {
            $grandTotals['religions'][$rel] = 0;
        }

        foreach ($students as $student) {
            $session = $student->sessions->first();
            if (!$session || !$session->schoolClass || !$session->section) continue;

            $classId = $session->schoolClass->id;
            $sectionId = $session->section->id;
            $key = $classId . '-' . $sectionId;

            if (!isset($strength[$key])) {
                $strength[$key] = [
                    'class_name' => $session->schoolClass->name,
                    'section_name' => $session->section->name,
                    'boys' => 0,
                    'girls' => 0,
                    'total' => 0,
                    'categories' => []
                ];
                foreach($categories as $cat) {
                    $strength[$key]['categories'][$cat->id] = 0;
                }
                foreach($religions as $rel) {
                    $strength[$key]['religions'][$rel] = 0;
                }
            }

            // Increment Gender
            if ($student->gender == 'Male') {
                $strength[$key]['boys']++;
                $grandTotals['boys']++;
            } elseif ($student->gender == 'Female') {
                $strength[$key]['girls']++;
                $grandTotals['girls']++;
            }
            $strength[$key]['total']++;
            $grandTotals['total']++;

            // Increment Category
            if ($student->student_category_id && isset($strength[$key]['categories'][$student->student_category_id])) {
                $strength[$key]['categories'][$student->student_category_id]++;
                $grandTotals['categories'][$student->student_category_id]++;
            }

            // Increment Religion
            if ($student->religion && isset($strength[$key]['religions'][$student->religion])) {
                $strength[$key]['religions'][$student->religion]++;
                $grandTotals['religions'][$student->religion]++;
            }
        }

        // Sort by class name (string comparison, maybe not perfect numeric sort but good enough)
        usort($strength, function($a, $b) {
            return $a['class_name'] <=> $b['class_name'] ?: $a['section_name'] <=> $b['section_name'];
        });

        return [
            'categories' => $categories,
            'religions' => $religions,
            'strength' => $strength,
            'grandTotals' => $grandTotals
        ];
    }

    /**
     * ==========================================
     * Age-Wise Summary Report
     * Cross-tab of class/section (rows) × age in years (columns), each split
     * Female / Male / Total. Ages are computed "as on" a reference date so the
     * same register can be reported at admission cut-off or today.
     * ==========================================
     */
    public function ageWiseSummaryReport(Request $request)
    {
        $asOn = $request->filled('as_on_date')
            ? \Carbon\Carbon::parse($request->as_on_date)
            : \Carbon\Carbon::today();

        $reportData = $this->getAgeWiseData($asOn);

        return view('school.reports.student-info.age_wise_summary_report', compact('reportData', 'asOn'));
    }

    public function exportAgeWiseSummaryReport(Request $request)
    {
        try {
            $asOn = $request->filled('as_on_date')
                ? \Carbon\Carbon::parse($request->as_on_date)
                : \Carbon\Carbon::today();

            $reportData = $this->getAgeWiseData($asOn);

            $pdf = Pdf::loadView('school.reports.exports.age_wise_summary_report_pdf', compact('reportData', 'asOn'))
                ->setPaper('a4', 'landscape');

            return $pdf->download('age-wise-summary-' . now()->format('Y-m-d') . '.pdf');
        } catch (\Exception $e) {
            Log::error('Report: Failed to export age-wise summary PDF.', ['error' => $e->getMessage()]);
            return back()->with('error', 'Failed to generate the PDF report. Please try again.');
        }
    }

    /**
     * Build the age-wise cross-tab for the session being reported.
     *
     * @param  \Carbon\Carbon  $asOn  reference date the ages are computed against
     */
    private function getAgeWiseData(\Carbon\Carbon $asOn): array
    {
        $sessionId = \App\Support\AcademicContext::effectiveId();
        $schoolId  = auth()->user()->school_id;

        $students = Student::onRegister($sessionId)
            ->withoutExited()
            ->where('students.school_id', $schoolId)
            ->with(['sessions' => function ($q) use ($sessionId) {
                $q->where('academic_session_id', $sessionId)->with(['schoolClass', 'section']);
            }])
            ->get();

        $rows        = [];   // keyed by class-section
        $agesPresent = [];   // set of integer ages that actually occur
        $hasUnknown  = false;

        $blankBucket = fn () => ['f' => 0, 'm' => 0, 'total' => 0];

        foreach ($students as $student) {
            $session = $student->sessions->first();
            if (!$session || !$session->schoolClass || !$session->section) {
                continue;
            }

            $key = $session->schoolClass->id . '-' . $session->section->id;
            if (!isset($rows[$key])) {
                $rows[$key] = [
                    'class_name'   => $session->schoolClass->name,
                    'section_name' => $session->section->name,
                    'class_sort'   => $session->schoolClass->sort_order ?? PHP_INT_MAX,
                    'ages'         => [],   // age => bucket
                    'unknown'      => 0,
                    'row_total'    => $blankBucket(),
                ];
            }

            // Resolve the age bucket (or "unknown" when DOB is missing / absurd).
            $age = null;
            if ($student->date_of_birth) {
                $a = \Carbon\Carbon::parse($student->date_of_birth)->diffInYears($asOn);
                // Guard against bad DOBs that would spawn runaway columns.
                if ($a >= 0 && $a <= 30) {
                    $age = $a;
                }
            }

            if ($age === null) {
                $rows[$key]['unknown']++;
                $hasUnknown = true;
            } else {
                $agesPresent[$age] = true;
                if (!isset($rows[$key]['ages'][$age])) {
                    $rows[$key]['ages'][$age] = $blankBucket();
                }
                $this->tallyGender($rows[$key]['ages'][$age], $student->gender);
            }

            $this->tallyGender($rows[$key]['row_total'], $student->gender);
        }

        // Ordered list of age columns actually present (e.g. 3..13).
        $ages = array_keys($agesPresent);
        sort($ages);

        // Sort rows by class level then section, matching the strength report.
        usort($rows, fn ($a, $b) =>
            [$a['class_sort'], $a['class_name'], $a['section_name']]
            <=> [$b['class_sort'], $b['class_name'], $b['section_name']]
        );

        // Column + grand totals.
        $colTotals   = [];
        $grandTotal  = ['f' => 0, 'm' => 0, 'total' => 0, 'unknown' => 0];
        foreach ($ages as $age) {
            $colTotals[$age] = $blankBucket();
        }
        foreach ($rows as $row) {
            foreach ($ages as $age) {
                if (isset($row['ages'][$age])) {
                    $colTotals[$age]['f']     += $row['ages'][$age]['f'];
                    $colTotals[$age]['m']     += $row['ages'][$age]['m'];
                    $colTotals[$age]['total'] += $row['ages'][$age]['total'];
                }
            }
            $grandTotal['f']       += $row['row_total']['f'];
            $grandTotal['m']       += $row['row_total']['m'];
            $grandTotal['total']   += $row['row_total']['total'];
            $grandTotal['unknown'] += $row['unknown'];
        }

        return [
            'ages'       => $ages,
            'rows'       => $rows,
            'colTotals'  => $colTotals,
            'grandTotal' => $grandTotal,
            'hasUnknown' => $hasUnknown,
        ];
    }

    /**
     * Increment F/M/Total on a bucket for one student's gender. "Other" counts
     * toward Total only (the columns are F/M/Total, like the reference report).
     */
    private function tallyGender(array &$bucket, ?string $gender): void
    {
        if ($gender === 'Female') {
            $bucket['f']++;
        } elseif ($gender === 'Male') {
            $bucket['m']++;
        }
        $bucket['total']++;
    }

    /**
     * ==========================================
     * Sibling Report Methods
     * ==========================================
     */
    public function siblingReport(Request $request)
    {
        $reportData = null;

        if ($request->has('filter')) {
            $reportData = $this->getSiblingReportData($request);
        }

        // The class filter used to be queried inline in the Blade view with
        // SchoolClass::all() — unordered, and a query in a template. Both fixed
        // here. See docs/class-ordering-consistency-plan.md.
        $classes = SchoolClass::orderedByLevel()->get();

        return view('school.reports.student-info.sibling_report', compact('reportData', 'classes'));
    }

    public function exportSiblingReport(Request $request)
    {
        try {
            $reportData = $this->getSiblingReportData($request);
            $pdf = Pdf::loadView('school.reports.exports.sibling_report_pdf', compact('reportData'))->setPaper('a4', 'landscape');
            return $pdf->download('sibling-report-' . now()->format('Y-m-d') . '.pdf');
        } catch (\Exception $e) {
            Log::error('Report: Failed to export sibling report PDF.', ['error' => $e->getMessage()]);
            return back()->with('error', 'Failed to generate the PDF report. Please try again.');
        }
    }

    private function getSiblingReportData(Request $request)
    {
        $currentSessionId = app(\App\Services\Academic\AcademicYearService::class)->currentId();
        $schoolId = auth()->user()->school_id;

        // The register of the session being reported.
        $students = Student::onRegister($currentSessionId)
            ->withoutExited()
            ->where('students.school_id', $schoolId)
            ->with(['sessions' => function($q) use ($currentSessionId) {
                $q->where('academic_session_id', $currentSessionId)->with(['schoolClass', 'section']);
            }])
            ->get();

        $groups = [];

        foreach ($students as $student) {
            // Priority: Guardian Email > Father Phone > Guardian Phone
            $key = null;
            if (!empty($student->guardian_email)) {
                $key = strtolower(trim($student->guardian_email));
            } elseif (!empty($student->father_phone)) {
                $key = trim($student->father_phone);
            } elseif (!empty($student->guardian_phone)) {
                $key = trim($student->guardian_phone);
            }

            if ($key) {
                if (!isset($groups[$key])) {
                    $groups[$key] = [
                        'guardian_name' => $student->guardian_name ?? $student->father_name ?? 'Unknown',
                        'guardian_phone' => $student->guardian_phone ?? $student->father_phone ?? 'N/A',
                        'guardian_email' => $student->guardian_email ?? 'N/A',
                        'students' => []
                    ];
                }
                $groups[$key]['students'][] = $student;
            }
        }

        // Filter out groups that only have 1 student (not siblings)
        $siblingGroups = array_filter($groups, function($group) {
            return count($group['students']) > 1;
        });

        // Add filter by Class if requested
        if ($request->filled('class_id')) {
            $classId = $request->class_id;
            $siblingGroups = array_filter($siblingGroups, function($group) use ($classId) {
                // Keep group if AT LEAST ONE sibling is in the selected class
                foreach ($group['students'] as $student) {
                    $session = $student->sessions->first();
                    if ($session && $session->school_class_id == $classId) {
                        return true;
                    }
                }
                return false;
            });
        }

        return ['groups' => $siblingGroups];
    }
}
