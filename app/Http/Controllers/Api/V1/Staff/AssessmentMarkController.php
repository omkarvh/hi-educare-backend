<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Staff;

use App\Enums\Assessment\OccurrenceStatus;
use App\Events\Assessment\OccurrencePublished;
use App\Http\Controllers\Api\V1\Staff\Concerns\ChecksAssessmentModule;
use App\Http\Controllers\Controller;
use App\Models\AcademicSession;
use App\Models\Assessment;
use App\Models\AssessmentOccurrence;
use App\Models\AssessmentResult;
use App\Models\Student;
use App\Services\Assessment\MarksheetPdf;
use App\Support\AcademicContext;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Symfony\Component\HttpFoundation\Response;

/**
 * Staff app — mark entry for one sitting, JSON mirror of the web
 * MarkEntryController. The fast grid, per-student autosave, bulk helpers and
 * the publish/reopen lifecycle. Policies enforce who may enter vs publish.
 */
class AssessmentMarkController extends Controller
{
    use AuthorizesRequests;
    use ChecksAssessmentModule;

    public function __construct()
    {
        $this->middleware(function ($request, $next) {
            $this->ensureAssessmentModule($request);

            return $next($request);
        });
    }

    /** The roster grid: one row per enrolled student + any saved result. */
    public function grid(Request $request, AssessmentOccurrence $occurrence): JsonResponse
    {
        $this->authorize('view', $occurrence);

        $occurrence->load('assessment.subject:id,name', 'assessment.schoolClass:id,name', 'assessment.section:id,name');
        $assessment = $occurrence->assessment;

        $results = $occurrence->results()->get()->keyBy('student_id');
        $canEnter = $request->user()->can('assessment.marks.enter') && !$occurrence->isLocked();

        $rows = $this->roster($assessment)->map(function (Student $s) use ($results) {
            $r = $results->get($s->id);

            return [
                'student_id' => $s->id,
                'name'       => trim(($s->first_name ?? '') . ' ' . ($s->last_name ?? '')),
                'roll_no'    => $s->roll_no,
                'marks'      => $r?->marks_obtained,
                'attendance' => $r?->attendance_status ?? 'present',
                'percentage' => $r?->percentage,
            ];
        });

        return response()->json([
            'data' => [
                'occurrence' => [
                    'id'             => $occurrence->id,
                    'scheduled_date' => optional($occurrence->scheduled_date)->format('d M, Y'),
                    'status'         => $occurrence->status?->value,
                    'status_label'   => $occurrence->status?->label(),
                    'is_locked'      => $occurrence->isLocked(),
                ],
                'assessment' => [
                    'id'            => $assessment->id,
                    'title'         => $assessment->title,
                    'subject'       => $assessment->subject?->name,
                    'class'         => $assessment->schoolClass?->name,
                    'section'       => $assessment->section?->name,
                    'total_marks'   => $assessment->total_marks,
                    'passing_marks' => $assessment->passing_marks,
                ],
                'can_enter'   => $canEnter,
                'can_publish' => $request->user()->can('assessment.marks.publish'),
                'students'    => $rows,
            ],
        ]);
    }

    /** Autosave a single student's mark/attendance. */
    public function save(Request $request, AssessmentOccurrence $occurrence): JsonResponse
    {
        $this->authorize('enterMarks', $occurrence);

        $data = $request->validate([
            'student_id'     => ['required', 'integer'],
            'marks_obtained' => ['nullable', 'numeric', 'min:0'],
            'attendance'     => ['required', 'in:present,absent'],
        ]);

        if ($occurrence->isLocked()) {
            return response()->json([
                'message' => 'This sitting is published/cancelled and locked. Reopen it to edit marks.',
            ], Response::HTTP_LOCKED);
        }

        $schoolId = $request->user()->school_id;
        $assessment = $occurrence->assessment;

        $student = Student::where('school_id', $schoolId)->findOrFail($data['student_id']);

        $absent = $data['attendance'] === 'absent';
        $marks = $absent ? null : $data['marks_obtained'];

        if (!$absent && $marks !== null && $marks > $assessment->total_marks) {
            return response()->json([
                'message' => 'Marks cannot exceed ' . $assessment->total_marks . '.',
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $result = AssessmentResult::firstOrNew([
            'assessment_occurrence_id' => $occurrence->id,
            'student_id'               => $student->id,
        ]);
        $result->fill([
            'school_id'         => $schoolId,
            'marks_obtained'    => $marks,
            'max_marks'         => $assessment->total_marks,
            'attendance_status' => $data['attendance'],
            'graded_by'         => optional($request->user()->staff)->id,
        ]);
        $result->syncPercentage();
        $result->save();

        return response()->json([
            'success'    => true,
            'percentage' => $result->percentage,
        ]);
    }

    /** Bulk helpers: mark everyone absent, or zero-fill blanks. */
    public function bulk(Request $request, AssessmentOccurrence $occurrence): JsonResponse
    {
        $this->authorize('enterMarks', $occurrence);

        $action = $request->validate([
            'action' => ['required', 'in:mark_all_absent,zero_blanks'],
        ])['action'];

        $schoolId = $request->user()->school_id;
        $assessment = $occurrence->assessment;
        $staffId = optional($request->user()->staff)->id;
        $existing = $occurrence->results()->get()->keyBy('student_id');

        foreach ($this->roster($assessment) as $student) {
            $result = $existing->get($student->id)
                ?? new AssessmentResult([
                    'assessment_occurrence_id' => $occurrence->id,
                    'student_id'               => $student->id,
                ]);

            if ($action === 'mark_all_absent') {
                $result->marks_obtained = null;
                $result->attendance_status = 'absent';
            } else {
                if ($result->exists && $result->marks_obtained !== null) {
                    continue;
                }
                $result->marks_obtained = 0;
                $result->attendance_status = 'present';
            }

            $result->school_id = $schoolId;
            $result->max_marks = $assessment->total_marks;
            $result->graded_by = $staffId;
            $result->syncPercentage();
            $result->save();
        }

        return response()->json([
            'message' => $action === 'mark_all_absent'
                ? 'All students marked absent.'
                : 'Blank entries set to zero.',
        ]);
    }

    /** Publish the sitting — results become visible to parents/students. */
    public function publish(Request $request, AssessmentOccurrence $occurrence): JsonResponse
    {
        $this->authorize('publish', $occurrence);

        $occurrence->update([
            'status'       => OccurrenceStatus::Published->value,
            'published_at' => now(),
        ]);

        OccurrencePublished::dispatch($occurrence);

        return response()->json(['message' => $this->publishMessage($occurrence)]);
    }

    /** Reopen a published sitting for corrections. */
    public function reopen(Request $request, AssessmentOccurrence $occurrence): JsonResponse
    {
        $this->authorize('publish', $occurrence);

        $occurrence->update([
            'status'       => OccurrenceStatus::Grading->value,
            'published_at' => null,
        ]);

        return response()->json(['message' => 'Sitting reopened for editing.']);
    }

    /** Class marksheet PDF for this sitting (streamed for download/share). */
    public function marksheet(Request $request, AssessmentOccurrence $occurrence, MarksheetPdf $pdf): Response
    {
        $this->authorize('view', $occurrence);

        return $pdf->forOccurrence($occurrence, $this->roster($occurrence->assessment))->stream(
            'marksheet-' . $occurrence->id . '.pdf'
        );
    }

    // ----------------------------------------------------------------------

    private function publishMessage(AssessmentOccurrence $occurrence): string
    {
        $next = $occurrence->assessment->occurrences()
            ->whereDate('scheduled_date', '>', $occurrence->scheduled_date)
            ->orderBy('scheduled_date')
            ->first();

        return $next
            ? 'Results published. Next sitting scheduled for ' . $next->scheduled_date->format('d M Y') . '.'
            : 'Results published.';
    }

    /** @return Collection<int, Student> */
    private function roster(Assessment $assessment): Collection
    {
        $sessionId = $assessment->academic_session_id ?? $this->resolveSessionId();

        return Student::query()
            ->whereHas('sessions', function ($q) use ($assessment, $sessionId) {
                $q->where('school_class_id', $assessment->school_class_id)
                    ->when($sessionId, fn ($qq) => $qq->where('academic_session_id', $sessionId))
                    ->when($assessment->section_id, fn ($qq) => $qq->where('section_id', $assessment->section_id));
            })
            ->orderByRaw('CAST(roll_no AS UNSIGNED), roll_no')
            ->get();
    }

    private function resolveSessionId(): ?int
    {
        return AcademicContext::getSessionId()
            ?? optional(AcademicSession::where('is_current', true)->first())->id;
    }
}
