<?php

namespace App\Http\Controllers\Api\V1\Parent;

use App\Http\Controllers\Controller;
use App\Models\CbcAssessmentRecord;
use App\Traits\AuthorizesParentStudent;
use App\Services\CbcReportService;
use Illuminate\Http\Request;

class CbcController extends Controller
{
    use AuthorizesParentStudent;

    public function __construct(
        private readonly CbcReportService $reportService,
    ) {}

    public function index(Request $request)
    {
        $request->validate(['student_id' => 'required|integer']);

        $student = $this->authorizeStudent($request, ['currentSession']);
        $studentId = $student->id;

        if (!$student->currentSession) {
            return response()->json(['message' => 'Student has no active session.'], 404);
        }

        // Fetch recent assessments for the student
        $assessments = CbcAssessmentRecord::with([
            'assessment.subject',
            'subStrand.strand'
        ])
        ->where('student_id', $studentId)
        ->latest('created_at')
        ->take(20)
        ->get();

        return response()->json([
            'data' => $assessments->map(function($record) {
                return [
                    'id' => $record->id,
                    'subject_name' => optional(optional($record->assessment)->subject)->name,
                    'strand_name' => optional(optional($record->subStrand)->strand)->name,
                    'sub_strand_name' => optional($record->subStrand)->name,
                    'rating' => $record->rating,
                    'teacher_comment' => $record->teacher_comment,
                    'assessed_at' => $record->created_at->format('Y-m-d H:i'),
                ];
            })
        ]);
    }

    public function downloadReport(Request $request)
    {
        $request->validate(['student_id' => 'required|integer']);
        $student = $this->authorizeStudent($request, ['currentSession']);

        if (!$student->currentSession) {
            return response()->json(['message' => 'Student has no active session.'], 404);
        }

        try {
            $pdf = $this->reportService->generatePdf($student, $student->currentSession->academic_session_id);
            $content = $pdf->output();

            while (ob_get_level() > 0) { ob_end_clean(); }

            return response($content, 200, [
                'Content-Type' => 'application/pdf',
                'Content-Disposition' => 'inline; filename="cbc_report_'.$student->admission_no.'.pdf"',
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Failed to generate report. It might not be ready yet.',
                'error' => $e->getMessage()
            ], 500);
        }
    }
}
