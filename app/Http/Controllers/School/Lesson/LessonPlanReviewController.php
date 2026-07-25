<?php

declare(strict_types=1);

namespace App\Http\Controllers\School\Lesson;

use App\Http\Controllers\Controller;
use App\Models\LessonPlan;
use App\Models\Staff;
use App\Services\LessonPlan\LessonPlanWorkflow;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * HOD review queue. A department head approves a plan (forwarding it to the
 * principal) or returns it to the teacher with per-section comments. Access is
 * scoped by `hod_id`: a teacher who is not the routed head sees an empty queue
 * and is 403'd on any individual plan, even though the role carries the
 * `lesson_plan.review` permission.
 */
class LessonPlanReviewController extends Controller
{
    private function restrictedStaff(): ?Staff
    {
        $user = Auth::user();
        return ($user->user_type === 'teacher' && $user->staff) ? $user->staff : null;
    }

    /** Abort unless the plan is awaiting HOD review and this user is its routed head. */
    private function authorizeAccess(LessonPlan $plan): void
    {
        if ($plan->status !== 'pending_hod') {
            abort(404);
        }
        $staff = $this->restrictedStaff();
        if ($staff && (int) $plan->hod_id !== (int) $staff->id) {
            abort(403, 'This plan is not routed to you for review.');
        }
    }

    public function index(): View
    {
        $staff = $this->restrictedStaff();

        $plans = LessonPlan::with(['schoolClass', 'section', 'subject', 'staff.user'])
            ->withCount('topics')
            ->where('status', 'pending_hod')
            ->when($staff, fn ($q) => $q->where('hod_id', $staff->id))
            ->orderBy('submitted_at')
            ->paginate(20);

        return view('school.lesson-plans.review.index', compact('plans'));
    }

    public function show(LessonPlan $lessonPlan): View
    {
        $this->authorizeAccess($lessonPlan);

        $lessonPlan->load([
            'schoolClass', 'section', 'subject', 'staff.user',
            'topics.syllabus', 'reviews.actor.user', 'comments.reviewer.user',
        ]);

        return view('school.lesson-plans.review.show', [
            'plan'    => $lessonPlan,
            'methods' => LessonPlanController::METHODS,
            'aids'    => LessonPlanController::AIDS,
            'mode'    => 'review', // approve → forwards; "return" sends back to teacher
        ]);
    }

    public function update(Request $request, LessonPlan $lessonPlan, LessonPlanWorkflow $workflow): RedirectResponse
    {
        $this->authorizeAccess($lessonPlan);

        $data = $request->validate([
            'action'     => ['required', Rule::in(['approve', 'return'])],
            'comment'    => ['nullable', 'string', 'required_if:action,return'],
            'comments'   => ['nullable', 'array'],
            'comments.*' => ['nullable', 'string'],
        ]);

        $staff = $this->restrictedStaff();

        try {
            if ($data['action'] === 'approve') {
                $workflow->hodApprove($lessonPlan, $staff, $data['comment'] ?? null);
                $msg = 'Plan approved and forwarded to the principal.';
            } else {
                $workflow->hodReturn($lessonPlan, $staff, $data['comment'], $data['comments'] ?? []);
                $msg = 'Plan returned to the teacher with your comments.';
            }
        } catch (\RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('school.lesson-plans.review.index')->with('success', $msg);
    }
}
