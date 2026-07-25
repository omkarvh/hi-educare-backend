<?php

declare(strict_types=1);

namespace App\Http\Controllers\School\Assessment;

use App\Enums\Assessment\OccurrenceStatus;
use App\Events\Assessment\OccurrencePublished;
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
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class MarkEntryController extends Controller
{
    use AuthorizesRequests;

    /** The fast inline grid: one row per enrolled student. */
    public function grid(AssessmentOccurrence $occurrence): View
    {
        $this->authorize('view', $occurrence);

        $occurrence->load('assessment.subject', 'assessment.schoolClass', 'assessment.section');
        $assessment = $occurrence->assessment;

        $students = $this->roster($assessment);
        $results = $occurrence->results()->get()->keyBy('student_id');

        $canEnter = auth()->user()->can('assessment.marks.enter') && !$occurrence->isLocked();

        return view('school.assessment.marks.grid', [
            'occurrence' => $occurrence,
            'assessment' => $assessment,
            'students'   => $students,
            'results'    => $results,
            'canEnter'   => $canEnter,
            'canPublish' => auth()->user()->can('assessment.marks.publish'),
        ]);
    }

    /** Autosave a single student's mark/attendance. Mirrors ExamMarks@saveAjax. */
    public function saveAjax(Request $request, AssessmentOccurrence $occurrence): JsonResponse
    {
        $this->authorize('enterMarks', $occurrence);

        $data = $request->validate([
            'student_id'     => ['required', 'integer'],
            'marks_obtained' => ['nullable', 'numeric', 'min:0'],
            'attendance'     => ['required', 'in:present,absent'],
        ]);

        // The policy already blocks locked sittings; this is a defensive 423.
        if ($occurrence->isLocked()) {
            return response()->json([
                'message' => 'This sitting is published/cancelled and locked. Reopen it to edit marks.',
            ], Response::HTTP_LOCKED);
        }

        $schoolId = $request->user()->school_id;
        $assessment = $occurrence->assessment;

        // Tenant guard: student must belong to this school (global scope enforces too).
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
    public function bulk(Request $request, AssessmentOccurrence $occurrence): RedirectResponse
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
            } else { // zero_blanks — only fill students with no mark yet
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

        return back()->with('success', $action === 'mark_all_absent'
            ? 'All students marked absent.'
            : 'Blank entries set to zero.');
    }

    /** Publish the sitting — results become visible to parents/students (P3). */
    public function publish(AssessmentOccurrence $occurrence): RedirectResponse
    {
        $this->authorize('publish', $occurrence);

        $occurrence->update([
            'status'       => OccurrenceStatus::Published->value,
            'published_at' => now(),
        ]);

        // Decoupled reactions: recurring assessments roll forward to the next
        // sitting; future listeners (parent notifications) hang off the same event.
        OccurrencePublished::dispatch($occurrence);

        return back()->with('success', $this->publishMessage($occurrence));
    }

    /** Reopen a published sitting for corrections. */
    public function reopen(AssessmentOccurrence $occurrence): RedirectResponse
    {
        $this->authorize('publish', $occurrence);

        $occurrence->update([
            'status'       => OccurrenceStatus::Grading->value,
            'published_at' => null,
        ]);

        return back()->with('success', 'Sitting reopened for editing.');
    }

    /** Class marksheet PDF for this sitting. */
    public function marksheet(AssessmentOccurrence $occurrence, MarksheetPdf $pdf): Response
    {
        $this->authorize('view', $occurrence);

        return $pdf->forOccurrence($occurrence, $this->roster($occurrence->assessment))->stream(
            'marksheet-' . $occurrence->id . '.pdf'
        );
    }

    // ----------------------------------------------------------------------

    /** Feedback that reflects whether a recurring next sitting was just scheduled. */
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

    /**
     * Enrolled students for the assessment's class/section in its academic
     * session — the student_session spine. Section-null = whole class.
     *
     * @return Collection<int, Student>
     */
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
