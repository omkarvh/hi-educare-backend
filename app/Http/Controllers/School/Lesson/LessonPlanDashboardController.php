<?php

declare(strict_types=1);

namespace App\Http\Controllers\School\Lesson;

use App\Http\Controllers\Controller;
use App\Models\AcademicSession;
use App\Models\LessonPlan;
use App\Models\LessonPlanTopic;
use App\Models\Staff;
use App\Support\AcademicContext;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class LessonPlanDashboardController extends Controller
{
    /** Teacher → scope everything to their own plans; admin → school-wide. */
    private function restrictedStaff(): ?Staff
    {
        $user = Auth::user();
        return ($user->user_type === 'teacher' && $user->staff) ? $user->staff : null;
    }

    public function index(): View
    {
        $today = Carbon::today();
        $staff = $this->restrictedStaff();

        // Graceful-degradation defaults.
        $totalPlans = 0;
        $draftPlans = 0;
        $pendingPlans = 0;
        $approvedPlans = 0;
        $rejectedPlans = 0;
        $thisWeekPlans = 0;
        $awaitingMyReview = 0;
        $awaitingApproval = 0;
        $coveragePct = null;
        $notCoveredCount = 0;
        $statusBreakdown = collect();
        $recentList = collect();

        try {
            $sessionId = AcademicContext::getSessionId()
                ?? optional(AcademicSession::where('is_current', true)->first())->id;

            // Base query: teachers see only their own plans.
            $base = fn () => LessonPlan::query()
                ->when($sessionId, fn ($q) => $q->where('academic_session_id', $sessionId))
                ->when($staff, fn ($q) => $q->where('staff_id', $staff->id));

            $totalPlans    = $base()->count();
            $draftPlans    = $base()->where('status', 'draft')->count();
            $pendingPlans  = $base()->whereIn('status', ['pending_hod', 'pending_principal'])->count();
            $approvedPlans = $base()->where('status', 'approved')->count();
            $rejectedPlans = $base()->where('status', 'rejected')->count();

            $thisWeekPlans = $base()
                ->whereDate('week_start_date', '<=', $today)
                ->whereDate('week_end_date', '>=', $today)
                ->count();

            // HOD: plans waiting on me. Admin/principal: all awaiting final approval.
            if ($staff) {
                $awaitingMyReview = LessonPlan::when($sessionId, fn ($q) => $q->where('academic_session_id', $sessionId))
                    ->where('status', 'pending_hod')
                    ->where('hod_id', $staff->id)->count();
            }
            $awaitingApproval = LessonPlan::when($sessionId, fn ($q) => $q->where('academic_session_id', $sessionId))
                ->where('status', 'pending_principal')->count();

            // Coverage % (reconciliation; shown when data exists).
            // Use ALL topics from started plan periods as the denominator so
            // pending topics count against completion (the period has started).
            $coverageBase = LessonPlanTopic::query()
                ->whereHas('lessonPlan', function ($q) use ($staff, $sessionId, $today) {
                    $q->whereNotIn('status', ['draft', 'rejected'])
                        ->whereDate('week_start_date', '<=', $today)
                        ->when($sessionId, fn ($x) => $x->where('academic_session_id', $sessionId))
                        ->when($staff, fn ($x) => $x->where('staff_id', $staff->id));
                });
            $coverageTotal = (clone $coverageBase)->count();
            if ($coverageTotal > 0) {
                $covered = (clone $coverageBase)->where('coverage_status', 'covered')->count();
                $partial = (clone $coverageBase)->where('coverage_status', 'partial')->count();
                $coveragePct = (int) round(($covered + 0.5 * $partial) / $coverageTotal * 100);
            }
            $notCoveredCount = (clone $coverageBase)->where('coverage_status', 'not_covered')->count();

            $statusBreakdown = $base()->selectRaw('status, COUNT(*) as total')
                ->groupBy('status')->pluck('total', 'status');

            $recentList = LessonPlan::with(['schoolClass', 'section', 'subject', 'staff.user'])
                ->when($sessionId, fn ($q) => $q->where('academic_session_id', $sessionId))
                ->when($staff, fn ($q) => $q->where('staff_id', $staff->id))
                ->orderByDesc('week_start_date')
                ->orderByDesc('updated_at')
                ->limit(8)->get();
        } catch (\Throwable $e) {
            report($e);
        }

        $isTeacher = (bool) $staff;

        return view('school.lesson-plans.dashboard', compact(
            'totalPlans', 'draftPlans', 'pendingPlans', 'approvedPlans', 'rejectedPlans',
            'thisWeekPlans', 'awaitingMyReview', 'awaitingApproval', 'coveragePct', 'notCoveredCount',
            'statusBreakdown', 'recentList', 'isTeacher'
        ));
    }

    public function guide(): View
    {
        return view('school.lesson-plans.guide');
    }
}
