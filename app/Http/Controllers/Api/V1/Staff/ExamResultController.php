<?php

namespace App\Http\Controllers\Api\V1\Staff;

use App\Http\Controllers\Controller;
use App\Models\Exam;
use App\Services\ResultAnalyticsService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Phase 4 — internal (staff app) result analytics API, backed by the frozen
 * exam_results snapshots. School scoping is enforced by the BelongsToSchool
 * global scope on the authenticated staff user's school.
 */
class ExamResultController extends Controller
{
    public function __construct(private ResultAnalyticsService $analytics)
    {
    }

    /**
     * GET /staff/exam-results/class?exam_id=&class_id=&section_id=&rank_by=
     */
    public function classAnalytics(Request $request): JsonResponse
    {
        $request->validate([
            'exam_id'    => 'required|exists:exams,id',
            'class_id'   => 'required|exists:school_classes,id',
            'section_id' => 'nullable|exists:sections,id',
            'rank_by'    => 'nullable|in:total,weighted',
        ]);

        // findOrFail respects the school scope → cross-tenant access 404s.
        $exam = Exam::findOrFail($request->exam_id);

        $data = $this->analytics->classAnalytics(
            $exam,
            (int) $request->class_id,
            $request->filled('section_id') ? (int) $request->section_id : null,
            $request->input('rank_by') === 'weighted' ? 'weighted' : 'total',
        );

        return response()->json(['data' => $data]);
    }

    /**
     * GET /staff/exam-results/student?exam_id=&student_id=
     */
    public function studentResult(Request $request): JsonResponse
    {
        $request->validate([
            'exam_id'    => 'required|exists:exams,id',
            'student_id' => 'required|exists:students,id',
        ]);

        $exam = Exam::findOrFail($request->exam_id);
        $data = $this->analytics->studentResult($exam, (int) $request->student_id);

        if (!$data) {
            return response()->json(['message' => 'No result snapshot found for this student.'], 404);
        }

        return response()->json(['data' => $data]);
    }
}
