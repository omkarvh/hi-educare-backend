<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Parent;

use App\Enums\Assessment\OccurrenceStatus;
use App\Http\Controllers\Controller;
use App\Models\AssessmentResult;
use App\Models\Student;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Mobile API: the active child's PUBLISHED continuous-assessment results.
 *
 * Visibility is anchored to the single source of truth — a result is returned
 * only when its occurrence is `published`. Nothing draft/grading ever leaks.
 */
class AssessmentController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $request->validate([
            'student_id' => 'required|integer|exists:students,id',
            'subject_id' => 'nullable|integer',
        ]);

        $student = $this->authorizeStudent($request);

        // Current session's assessments only (Recipe A — assessments carry the FK).
        $sessionId = app(\App\Services\Academic\AcademicYearService::class)->currentOrNull()?->id;

        $results = AssessmentResult::query()
            ->where('student_id', $student->id)
            ->whereHas('occurrence', fn ($q) => $q->where('status', OccurrenceStatus::Published->value))
            ->when($sessionId, fn ($q) => $q->whereHas(
                'occurrence.assessment',
                fn ($qq) => $qq->where('academic_session_id', $sessionId)
            ))
            ->with([
                'occurrence:id,assessment_id,scheduled_date,status',
                'occurrence.assessment:id,title,type,subject_id,school_class_id,section_id,total_marks,passing_marks',
                'occurrence.assessment.subject:id,name',
            ])
            ->when($request->filled('subject_id'), fn ($q) => $q->whereHas(
                'occurrence.assessment',
                fn ($qq) => $qq->where('subject_id', $request->integer('subject_id'))
            ))
            ->get()
            ->sortByDesc(fn ($r) => optional($r->occurrence)->scheduled_date)
            ->values();

        $data = $results->map(function (AssessmentResult $r) {
            $assessment = optional($r->occurrence)->assessment;
            $passing = $assessment?->passing_marks;
            $absent = $r->attendance_status === 'absent';

            return [
                'id'             => $r->id,
                'assessment'     => $assessment?->title,
                'type'           => $assessment?->type?->label(),
                'subject'        => $assessment?->subject?->name,
                'date'           => optional(optional($r->occurrence)->scheduled_date)->format('d M, Y'),
                'absent'         => $absent,
                'marks_obtained' => $absent ? null : $r->marks_obtained,
                'total_marks'    => $r->max_marks,
                'percentage'     => $absent ? null : $r->percentage,
                'passed'         => ($absent || $passing === null || $r->marks_obtained === null)
                    ? null
                    : ($r->marks_obtained >= $passing),
                'remarks'        => $r->remarks,
            ];
        });

        return response()->json(['data' => $data]);
    }

    // ------------------------------------------------------------------

    /** Confirm the requested child belongs to this guardian (parent API convention). */
    private function authorizeStudent(Request $request): Student
    {
        $user = $request->user();

        $student = Student::where('id', (int) $request->input('student_id'))
            ->where('school_id', $user->school_id)
            ->where(function ($query) use ($user) {
                $query->where('guardian_email', $user->email)
                    ->orWhere('parent_email', $user->email)
                    ->orWhere('student_email', $user->email);
            })
            ->first();

        abort_unless($student !== null, 403, 'Unauthorized or student not found.');

        return $student;
    }
}
