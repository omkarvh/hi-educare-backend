<?php

declare(strict_types=1);

namespace App\Http\Controllers\School\Lesson;

use App\Http\Controllers\Controller;
use App\Models\LessonPlan;
use App\Models\Staff;
use App\Services\LessonPlan\LessonPlanCoverageService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

/**
 * Post-week coverage tracking. A teacher marks each planned topic Covered /
 * Partial / Not-covered after the week ends; Covered/Partial auto-feed the
 * Classwork logbook via the coverage service. Teachers are scoped to their own
 * plans; admins may reconcile any.
 */
class LessonPlanCoverageController extends Controller
{
    private function restrictedStaff(): ?Staff
    {
        $user = Auth::user();
        return ($user->user_type === 'teacher' && $user->staff) ? $user->staff : null;
    }

    private function authorizeOwnership(LessonPlan $plan): void
    {
        $staff = $this->restrictedStaff();
        if ($staff && (int) $plan->staff_id !== (int) $staff->id) {
            abort(403, 'You can only reconcile coverage for your own lesson plans.');
        }
    }

    public function index(Request $request): View
    {
        $staff = $this->restrictedStaff();
        $today = Carbon::today();

        $query = LessonPlan::with(['schoolClass', 'section', 'subject', 'staff.user'])
            ->withCount([
                'topics',
                'topics as covered_count' => fn ($q) => $q->whereIn('coverage_status', ['covered', 'partial']),
                'topics as pending_count' => fn ($q) => $q->where('coverage_status', 'pending'),
            ])
            // Coverage applies to committed plans whose period has started.
            ->whereNotIn('status', ['draft', 'rejected'])
            ->whereDate('week_start_date', '<=', $today)
            ->when($staff, fn ($q) => $q->where('staff_id', $staff->id));

        if ($request->filled('show') && $request->show === 'pending') {
            $query->whereHas('topics', fn ($q) => $q->where('coverage_status', 'pending'));
        }

        $plans = $query->orderByDesc('week_end_date')->paginate(20)->withQueryString();

        return view('school.lesson-plans.coverage.index', compact('plans'));
    }

    public function show(LessonPlan $lessonPlan): View
    {
        $this->authorizeOwnership($lessonPlan);
        $lessonPlan->load(['schoolClass', 'section', 'subject', 'staff.user', 'topics.syllabus']);

        return view('school.lesson-plans.coverage.show', ['plan' => $lessonPlan]);
    }

    public function save(Request $request, LessonPlan $lessonPlan, LessonPlanCoverageService $service): RedirectResponse
    {
        $this->authorizeOwnership($lessonPlan);

        // Coverage is a post-class reconciliation: only for committed plans whose
        // period has started. Guards the route directly so a hand-crafted POST
        // can't auto-log Classwork for a draft or future plan.
        if (in_array($lessonPlan->status, ['draft', 'rejected'], true)) {
            return back()->with('error', 'Coverage can only be recorded for a submitted or approved plan.');
        }
        if ($lessonPlan->week_start_date && $lessonPlan->week_start_date->gt(Carbon::today())) {
            return back()->with('error', 'Coverage can be recorded only after the plan period has started.');
        }

        $data = $request->validate([
            'topics'                    => ['required', 'array'],
            'topics.*.coverage_status'  => ['required', 'in:pending,covered,partial,not_covered'],
            'topics.*.coverage_reason'  => ['nullable', 'string', 'max:1000'],
            'topics.*.covered_on'       => ['nullable', 'date'],
        ]);

        $updated = $service->apply($lessonPlan, $data['topics']);

        return redirect()->route('school.lesson-plans.coverage.index')
            ->with('success', "Coverage updated for {$updated} topic(s). Covered topics were logged to Classwork & Logbook.");
    }
}
