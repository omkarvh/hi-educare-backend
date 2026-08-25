<?php

namespace App\Http\Controllers\School\Exam;

use App\Http\Controllers\Controller;
use App\Models\Exam;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Services\ResultAnalyticsService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;

/**
 * Phase 4 — class-wise Result Analytics (reads the frozen exam_results snapshots).
 */
class ExamResultAnalyticsController extends Controller
{
    public function __construct(private ResultAnalyticsService $analytics)
    {
    }

    public function index(Request $request)
    {
        $exams    = Exam::with('academicSession')
            ->forSession(\App\Support\AcademicContext::effectiveId())
            ->latest()
            ->get();
        $classes  = SchoolClass::orderedByLevel()->get();
        $sections = collect();
        $data     = null;

        $selectedExamId    = $request->input('exam_id');
        $selectedClassId   = $request->input('class_id');
        $selectedSectionId = $request->input('section_id');
        $rankBy            = $request->input('rank_by', 'total');

        if ($selectedClassId) {
            $sections = Section::where('school_class_id', $selectedClassId)->get();
        }

        if ($selectedExamId && $selectedClassId) {
            $exam = Exam::findOrFail($selectedExamId);
            $data = $this->analytics->classAnalytics(
                $exam,
                (int) $selectedClassId,
                $selectedSectionId ? (int) $selectedSectionId : null,
                $rankBy === 'weighted' ? 'weighted' : 'total',
            );
        }

        return view('school.exams.analytics.index', compact(
            'exams', 'classes', 'sections', 'data',
            'selectedExamId', 'selectedClassId', 'selectedSectionId', 'rankBy'
        ));
    }

    /**
     * Merit / rank-sheet PDF for the selected class.
     */
    public function exportMeritList(Request $request)
    {
        $request->validate([
            'exam_id'    => 'required|exists:exams,id',
            'class_id'   => 'required|exists:school_classes,id',
            'section_id' => 'nullable|exists:sections,id',
            'rank_by'    => 'nullable|in:total,weighted',
        ]);

        $exam = Exam::findOrFail($request->exam_id);
        $class = SchoolClass::findOrFail($request->class_id);
        $section = $request->section_id ? Section::find($request->section_id) : null;

        $data = $this->analytics->classAnalytics(
            $exam,
            (int) $request->class_id,
            $request->section_id ? (int) $request->section_id : null,
            $request->input('rank_by') === 'weighted' ? 'weighted' : 'total',
        );

        $school = auth()->user()->school;

        $pdf = Pdf::loadView('school.exams.analytics.merit_pdf', compact('data', 'exam', 'class', 'section', 'school'))
            ->setPaper('a4', 'portrait');

        $name = 'Merit-List-' . $class->name . ($section ? '-' . $section->name : '') . '-' . str_replace(' ', '_', $exam->name) . '.pdf';
        return $pdf->stream($name);
    }
}
