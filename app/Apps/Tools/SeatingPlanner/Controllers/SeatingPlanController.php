<?php

declare(strict_types=1);

namespace App\Apps\Tools\SeatingPlanner\Controllers;

use App\Apps\Tools\SeatingPlanner\Models\ExamHall;
use App\Apps\Tools\SeatingPlanner\Models\SeatingPlan;
use App\Apps\Tools\SeatingPlanner\Services\StudentPoolResolver;
use App\Http\Controllers\Controller;
use App\Models\Exam;
use App\Models\SchoolClass;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SeatingPlanController extends Controller
{
    public function __construct(private readonly StudentPoolResolver $pool)
    {
    }

    public function index(Request $request): View
    {
        $plans = SeatingPlan::with('exam')
            ->withCount('allocations')
            ->orderByDesc('created_at')
            ->paginate(20);

        return view('apps.tools.seating-planner.plans.index', compact('plans'));
    }

    public function create(Request $request): View
    {
        $exams   = Exam::orderByDesc('start_date')->get();
        $classes = SchoolClass::with('sections')->orderedByLevel()->get();
        $halls   = ExamHall::active()->orderBy('name')->get();

        return view('apps.tools.seating-planner.plans.create', compact('exams', 'classes', 'halls'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'exam_id'      => 'required|exists:exams,id',
            'name'         => 'required|string|max:200',
            'sitting_date' => 'nullable|date',
            'strategy'     => 'required|in:sequential,interleaved,snake',
            'fill_order'   => 'required|in:column,row',
            'seat_gap'     => 'nullable|integer|min:0|max:5',
            'scope'        => 'required|array|min:1',
            'scope.*'      => 'string',
            'halls'        => 'required|array|min:1',
            'halls.*'      => 'integer|exists:apps_exam_halls,id',
        ]);

        $exam  = Exam::findOrFail($validated['exam_id']);
        $scope = $this->parseScope($validated['scope']);

        if (empty($scope)) {
            return back()->withInput()->with('error', 'Select at least one class or section.');
        }

        // Validate the selected halls belong to this school (tenant scope) and are active.
        $halls = ExamHall::active()->whereIn('id', $validated['halls'])->get();
        if ($halls->isEmpty()) {
            return back()->withInput()->with('error', 'Select at least one active hall.');
        }

        $summary = $this->pool->summary($exam, $scope);

        $plan = SeatingPlan::create([
            'exam_id'             => $exam->id,
            'academic_session_id' => $this->pool->sessionId($exam),
            'name'                => $validated['name'],
            'sitting_date'        => $validated['sitting_date'] ?? null,
            'strategy'            => $validated['strategy'],
            'fill_order'          => $validated['fill_order'],
            'seat_gap'            => (int) ($validated['seat_gap'] ?? 0),
            'scope_json'          => $scope,
            'status'              => 'draft',
            'total_students'      => $summary['total'],
            'total_capacity'      => (int) $halls->sum('capacity'),
            'generated_by'        => $request->user()->id,
        ]);

        foreach ($halls->values() as $i => $hall) {
            $plan->planHalls()->create([
                'hall_id'    => $hall->id,
                'sort_order' => $i,
            ]);
        }

        return redirect()->route('school.apps.seating.plans.show', $plan)
            ->with('success', 'Plan saved as draft. Review the pool vs capacity, then generate seating.');
    }

    public function show(SeatingPlan $plan): View
    {
        $plan->load(['exam', 'halls', 'academicSession']);

        $classes = SchoolClass::whereIn('id', collect($plan->scope_json)->pluck('class_id'))
            ->get()->keyBy('id');

        // The exam may have been deleted out from under the plan (no FK by design).
        $summary = $plan->exam
            ? $this->pool->summary($plan->exam, $plan->scope_json ?? [])
            : ['total' => 0, 'by_class' => []];

        return view('apps.tools.seating-planner.plans.show', compact('plan', 'classes', 'summary'));
    }

    public function destroy(SeatingPlan $plan): RedirectResponse
    {
        if ($plan->isFinalized()) {
            return back()->with('error', 'Unlock the plan before deleting it.');
        }

        $plan->delete();

        return redirect()->route('school.apps.seating.plans.index')
            ->with('success', 'Plan deleted.');
    }

    /**
     * Lock the plan: no more regeneration or seat edits until unlocked.
     */
    public function finalize(Request $request, SeatingPlan $plan): RedirectResponse
    {
        if (! $plan->allocations()->exists()) {
            return back()->with('error', 'Generate the seating before finalizing.');
        }

        $plan->update([
            'status'       => 'finalized',
            'finalized_by' => $request->user()->id,
            'finalized_at' => now(),
        ]);

        return back()->with('success', 'Plan finalized and locked.');
    }

    /**
     * Reopen a finalized plan for editing / regeneration.
     */
    public function unlock(SeatingPlan $plan): RedirectResponse
    {
        $plan->update([
            'status'       => 'draft',
            'finalized_by' => null,
            'finalized_at' => null,
        ]);

        return back()->with('success', 'Plan unlocked — you can edit or regenerate it now.');
    }

    /**
     * AJAX — live pool size for the capacity meter on the builder.
     */
    public function poolPreview(Request $request): JsonResponse
    {
        $request->validate([
            'exam_id' => 'required|exists:exams,id',
            'scope'   => 'array',
            'scope.*' => 'string',
        ]);

        $exam    = Exam::findOrFail($request->input('exam_id'));
        $scope   = $this->parseScope($request->input('scope', []));
        $summary = $this->pool->summary($exam, $scope);

        return response()->json($summary);
    }

    /**
     * Turn "classId:sectionId" / "classId:" form values into scope entries.
     *
     * @param array<int, string> $raw
     * @return array<int, array{class_id: int, section_id: int|null}>
     */
    private function parseScope(array $raw): array
    {
        $scope = [];
        foreach ($raw as $value) {
            [$classId, $sectionId] = array_pad(explode(':', (string) $value, 2), 2, null);
            if (! $classId) {
                continue;
            }
            $scope[] = [
                'class_id'   => (int) $classId,
                'section_id' => ($sectionId !== null && $sectionId !== '') ? (int) $sectionId : null,
            ];
        }

        return $scope;
    }
}
