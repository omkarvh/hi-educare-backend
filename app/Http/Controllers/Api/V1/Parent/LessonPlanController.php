<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Parent;

use App\Http\Controllers\Controller;
use App\Models\LessonPlan;
use App\Models\Student;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Read-only parent/student view of the Lesson Planner: "what is being taught"
 * plus syllabus-coverage progress.
 *
 * Lesson plans are authored by teachers and routed through HOD/principal
 * approval; only APPROVED plans for the child's current class+section are
 * exposed here. Internal review notes, HOD/principal comments and draft plans
 * are never returned. Everything is scoped to the active child + school.
 */
class LessonPlanController extends Controller
{
    /** Only finalized plans are visible to guardians. */
    private const VISIBLE_STATUS = 'approved';

    public function index(Request $request): JsonResponse
    {
        $request->validate([
            'student_id' => 'required|integer|exists:students,id',
            'subject_id' => 'nullable|integer',
        ]);

        $student = $this->authorizeStudent($request);

        $currentSession = $student->sessions->firstWhere('academicSession.is_current', true);
        if (!$currentSession) {
            return response()->json(['data' => []]);
        }

        $query = LessonPlan::with(['subject:id,name', 'staff.user:id,name', 'topics'])
            ->where('school_id', $student->school_id)
            ->where('status', self::VISIBLE_STATUS)
            ->where('school_class_id', $currentSession->school_class_id)
            // Section-specific plans for this child, or class-wide plans (null section).
            ->where(function ($q) use ($currentSession) {
                $q->where('section_id', $currentSession->section_id)
                  ->orWhereNull('section_id');
            })
            ->orderByDesc('week_start_date');

        if ($request->filled('subject_id')) {
            $query->where('subject_id', (int) $request->input('subject_id'));
        }

        $plans = $query->get()->map(fn (LessonPlan $plan) => $this->transform($plan));

        return response()->json(['data' => $plans]);
    }

    // ------------------------------------------------------------------

    private function transform(LessonPlan $plan): array
    {
        $topics = $plan->topics;
        $total = $topics->count();
        $covered = $topics->where('coverage_status', 'covered')->count();
        $partial = $topics->where('coverage_status', 'partial')->count();
        $notCovered = $topics->where('coverage_status', 'not_covered')->count();

        // Coverage % gives partial topics half weight.
        $percent = $total > 0
            ? (int) round((($covered + $partial * 0.5) / $total) * 100)
            : 0;

        return [
            'id'                  => $plan->id,
            'title'               => $plan->title,
            'subject_name'        => $plan->subject?->name,
            'teacher_name'        => $plan->staff?->user?->name,
            'week_start_date'     => optional($plan->week_start_date)->format('d M, Y'),
            'week_end_date'       => optional($plan->week_end_date)->format('d M, Y'),
            'learning_objectives' => $plan->learning_objectives,
            'teaching_methods'    => $this->toList($plan->teaching_methods),
            'teaching_aids'       => $this->toList($plan->teaching_aids),
            'homework_planned'    => $plan->homework_planned,
            'planned_periods'     => $plan->planned_periods,
            'coverage' => [
                'total'       => $total,
                'covered'     => $covered,
                'partial'     => $partial,
                'not_covered' => $notCovered,
                'percent'     => $percent,
            ],
            'topics' => $topics->map(fn ($t) => [
                'topic_text'      => $t->topic_text,
                'coverage_status' => $t->coverage_status ?? 'pending',
                'covered_on'      => optional($t->covered_on)->format('d M, Y'),
            ])->values(),
        ];
    }

    /** teaching_methods / teaching_aids are cast to array; normalize to a clean list. */
    private function toList($value): array
    {
        if (is_array($value)) {
            return array_values(array_filter($value, fn ($v) => $v !== null && $v !== ''));
        }
        return ($value === null || $value === '') ? [] : [(string) $value];
    }

    /**
     * Resolve the requested child and confirm it belongs to this guardian.
     * Same convention as the other parent API controllers (Exam/PTM/OSM).
     */
    private function authorizeStudent(Request $request): Student
    {
        $studentId = (int) $request->input('student_id');
        $user = $request->user();

        $student = Student::with(['sessions.academicSession'])
            ->where('id', $studentId)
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
