<?php

namespace App\Http\Controllers\School\Cbc;

use App\Http\Controllers\Controller;
use App\Models\AcademicSession;
use App\Models\CbcAssessment;
use App\Models\CbcAssessmentRecord;
use App\Models\CbcCompetency;
use App\Models\CbcStrand;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\Student;
use App\Models\StudentCompetencyScore;
use App\Services\CbcReportService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ReportController extends Controller
{
    public function __construct(
        private readonly CbcReportService $reportService,
    ) {}

    public function index()
    {
        $classes = SchoolClass::orderedByLevel()->with('sections')->get();

        $currentSession = app(\App\Services\Academic\AcademicYearService::class)->currentOrNull();

        // ── Analytics: per-section readiness ──
        $sectionStats = collect();

        if ($currentSession) {
            // Get section IDs that have at least one CBC assessment
            $assessedSections = CbcAssessment::select('section_id')
                ->selectRaw('COUNT(*) as assessment_count')
                ->selectRaw('COUNT(DISTINCT subject_id) as subject_count')
                ->groupBy('section_id')
                ->pluck('assessment_count', 'section_id');

            $subjectCounts = CbcAssessment::select('section_id')
                ->selectRaw('COUNT(DISTINCT subject_id) as subject_count')
                ->groupBy('section_id')
                ->pluck('subject_count', 'section_id');

            // Count students graded per section
            $gradedStudents = CbcAssessmentRecord::select('cbc_assessment_records.student_id', 'cbc_assessments.section_id')
                ->join('cbc_assessments', 'cbc_assessments.id', '=', 'cbc_assessment_records.cbc_assessment_id')
                ->groupBy('cbc_assessments.section_id', 'cbc_assessment_records.student_id')
                ->get()
                ->groupBy('section_id')
                ->map(fn($group) => $group->count());

            // Total students per section in current session
            $totalStudents = DB::table('student_session')
                ->where('academic_session_id', $currentSession->id)
                ->select('section_id')
                ->selectRaw('COUNT(*) as total')
                ->groupBy('section_id')
                ->pluck('total', 'section_id');

            foreach ($classes as $class) {
                foreach ($class->sections as $section) {
                    $secId = $section->id;
                    $assessed = $assessedSections->get($secId, 0);
                    if ($assessed > 0) {
                        $sectionStats->push([
                            'class_name'       => $class->name,
                            'section_name'     => $section->name,
                            'section_id'       => $secId,
                            'assessments'      => $assessed,
                            'subjects'         => $subjectCounts->get($secId, 0),
                            'graded_students'  => $gradedStudents->get($secId, 0),
                            'total_students'   => $totalStudents->get($secId, 0),
                        ]);
                    }
                }
            }
        }

        // ── Summary totals ──
        $totalAssessments   = CbcAssessment::count();
        $totalGradedRecords = CbcAssessmentRecord::count();
        $totalCompetencies  = CbcCompetency::count();
        $totalStrands       = CbcStrand::count();

        return view('school.cbc.reports.index', compact(
            'classes',
            'sectionStats',
            'totalAssessments',
            'totalGradedRecords',
            'totalCompetencies',
            'totalStrands',
        ));
    }

    public function generate(Request $request)
    {
        $request->validate([
            'student_id' => 'required',
            'section_id' => 'required_if:student_id,all|nullable|exists:sections,id',
            'academic_session_id' => 'nullable|exists:academic_sessions,id',
        ]);

        $sessionId = $request->academic_session_id
            ?? app(\App\Services\Academic\AcademicYearService::class)->current()->id;

        // Bulk Generation
        if ($request->student_id === 'all') {
            $section = Section::with('schoolClass')->findOrFail($request->section_id);
            // The section's register for the requested session — bulk CBC report cards
            // for a past year cover everyone who was in that section that year.
            $students = Student::onRegister($sessionId)
                ->withoutExited()
                ->where(Student::ENROLLMENT_ALIAS . '.section_id', $section->id)
                ->orderBy('students.first_name')
                ->get();

            if ($students->isEmpty()) {
                return redirect()->back()->with('error', 'No students found in the selected section.');
            }

        try {
            $pdf = $this->reportService->generateBulkPdf($students, $sessionId);
            $content = $pdf->output();

            $className = $section->schoolClass ? $section->schoolClass->name : 'class';
            $filename = 'cbc_bulk_report_' . str_replace(' ', '_', $className . '_' . $section->name) . '_' . now()->format('Ymd') . '.pdf';

            while (ob_get_level() > 0) { ob_end_clean(); }

            return response($content, 200, [
                'Content-Type' => 'application/pdf',
                'Content-Disposition' => 'inline; filename="'.$filename.'"',
            ]);
        } catch (\Exception $e) {
            return response("<h1>Bulk PDF Generation Failed Locally</h1><p><strong>Error:</strong> {$e->getMessage()}</p><p><strong>File:</strong> {$e->getFile()} (Line {$e->getLine()})</p><pre>{$e->getTraceAsString()}</pre>", 500);
        }
        }

        // Single Generation
        $request->validate(['student_id' => 'exists:students,id']);
        
        $student = Student::findOrFail($request->student_id);

        try {
            $pdf = $this->reportService->generatePdf($student, $sessionId);
            $content = $pdf->output(); // Force render to catch errors

            $filename = 'cbc_report_' . $student->admission_no . '_' . now()->format('Ymd') . '.pdf';

            while (ob_get_level() > 0) { ob_end_clean(); }

            return response($content, 200, [
                'Content-Type' => 'application/pdf',
                'Content-Disposition' => 'inline; filename="'.$filename.'"',
            ]);
        } catch (\Exception $e) {
            // Display the exact error on screen instead of a blank PDF
            return response("<h1>PDF Generation Failed Locally</h1><p><strong>Error:</strong> {$e->getMessage()}</p><p><strong>File:</strong> {$e->getFile()} (Line {$e->getLine()})</p><pre>{$e->getTraceAsString()}</pre>", 500);
        }
    }
}
