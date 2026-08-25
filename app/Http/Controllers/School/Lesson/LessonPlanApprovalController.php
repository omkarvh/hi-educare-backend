<?php

declare(strict_types=1);

namespace App\Http\Controllers\School\Lesson;

use App\Http\Controllers\Controller;
use App\Models\LessonPlan;
use App\Models\SchoolClass;
use App\Models\Staff;
use App\Services\LessonPlan\LessonPlanWorkflow;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Principal / admin approval queue. Final approve (single or bulk) or reject a
 * plan back to the teacher with per-section comments. School-wide scope.
 */
class LessonPlanApprovalController extends Controller
{
    private function actingStaff(): ?Staff
    {
        return optional(Auth::user())->staff;
    }

    public function index(Request $request): View
    {
        $query = LessonPlan::with(['schoolClass', 'section', 'subject', 'staff.user'])
            ->withCount('topics')
            ->where('status', 'pending_principal');

        if ($request->filled('class_id')) {
            $query->where('school_class_id', $request->class_id);
        }

        $plans = $query->orderBy('submitted_at')->paginate(20)->withQueryString();
        $classes = SchoolClass::orderedByLevel()->get();

        return view('school.lesson-plans.approvals.index', compact('plans', 'classes'));
    }

    public function show(LessonPlan $lessonPlan): View
    {
        abort_unless($lessonPlan->status === 'pending_principal', 404);

        $lessonPlan->load([
            'schoolClass', 'section', 'subject', 'staff.user', 'hod.user',
            'topics.syllabus', 'reviews.actor.user', 'comments.reviewer.user',
        ]);

        return view('school.lesson-plans.approvals.show', [
            'plan'    => $lessonPlan,
            'methods' => LessonPlanController::METHODS,
            'aids'    => LessonPlanController::AIDS,
            'mode'    => 'approval',
        ]);
    }

    public function update(Request $request, LessonPlan $lessonPlan, LessonPlanWorkflow $workflow): RedirectResponse
    {
        abort_unless($lessonPlan->status === 'pending_principal', 404);

        $data = $request->validate([
            'action'     => ['required', Rule::in(['approve', 'reject'])],
            'comment'    => ['nullable', 'string', 'required_if:action,reject'],
            'comments'   => ['nullable', 'array'],
            'comments.*' => ['nullable', 'string'],
        ]);

        try {
            if ($data['action'] === 'approve') {
                $workflow->approve($lessonPlan, $this->actingStaff(), $data['comment'] ?? null);
                $msg = 'Lesson plan approved.';
            } else {
                $workflow->reject($lessonPlan, $this->actingStaff(), $data['comment'], $data['comments'] ?? []);
                $msg = 'Lesson plan returned to the teacher.';
            }
        } catch (\RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('school.lesson-plans.approvals.index')->with('success', $msg);
    }

    /** Approve several pending plans at once. Skips any that aren't approvable. */
    public function bulkApprove(Request $request, LessonPlanWorkflow $workflow): RedirectResponse
    {
        $data = $request->validate([
            'plan_ids'   => ['required', 'array'],
            'plan_ids.*' => ['integer'],
        ]);

        $plans = LessonPlan::whereIn('id', $data['plan_ids'])
            ->where('status', 'pending_principal')
            ->get();

        $actor = $this->actingStaff();
        $approved = 0;
        foreach ($plans as $plan) {
            try {
                $workflow->approve($plan, $actor);
                $approved++;
            } catch (\RuntimeException $e) {
                // Skip anything that changed state underneath us.
            }
        }

        return redirect()->route('school.lesson-plans.approvals.index')
            ->with('success', "{$approved} lesson plan(s) approved.");
    }
}
