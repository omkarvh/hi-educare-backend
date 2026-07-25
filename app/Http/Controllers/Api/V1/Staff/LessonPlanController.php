<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Staff;

use App\Http\Controllers\Controller;
use App\Models\AcademicSession;
use App\Models\LessonPlan;
use App\Models\LessonPlanTopic;
use App\Models\Staff;
use App\Support\AcademicContext;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;

class LessonPlanController extends Controller
{
    private function checkModuleEnabled(Request $request)
    {
        $user = $request->user();
        if (!$user->school->isModuleEnabled('lesson_plan')) {
            abort(response()->json([
                'error' => 'module_disabled',
                'message' => 'The Lesson Planner module is currently disabled for your school.'
            ], 403));
        }
    }

    private function restrictedStaff(): ?Staff
    {
        $user = Auth::user();
        return ($user->user_type === 'teacher' && $user->staff) ? $user->staff : null;
    }

    public function dashboard(Request $request)
    {
        $this->checkModuleEnabled($request);

        $today = Carbon::today();
        $staff = $this->restrictedStaff();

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

            if ($staff) {
                $awaitingMyReview = LessonPlan::where('status', 'pending_hod')
                    ->where('hod_id', $staff->id)->count();
            }
            $awaitingApproval = LessonPlan::when($sessionId, fn ($q) => $q->where('academic_session_id', $sessionId))
                ->where('status', 'pending_principal')->count();

            // Coverage %: use ALL topics from started plan periods as denominator
            // so pending topics count against completion (same logic as web dashboard).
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

            $recentList = LessonPlan::with(['schoolClass:id,name', 'section:id,name', 'subject:id,name', 'staff.user:id,name'])
                ->withCount('topics')
                ->when($sessionId, fn ($q) => $q->where('academic_session_id', $sessionId))
                ->when($staff, fn ($q) => $q->where('staff_id', $staff->id))
                ->orderByDesc('week_start_date')
                ->orderByDesc('updated_at')
                ->limit(8)->get()->map(function($p) {
                    return [
                        'id' => $p->id,
                        'title' => trim($p->title ?? ''),
                        'week' => ($p->week_start_date?->format('d M') ?? '') . ' - ' . ($p->week_end_date?->format('d M') ?? ''),
                        'teacher' => trim($p->staff->user->name ?? ''),
                        'class_section' => ($p->schoolClass->name ?? '') . ' / ' . ($p->section->name ?? ''),
                        'subject' => $p->subject->name ?? '',
                        'topics_count' => $p->topics_count ?? 0,
                        'status' => $p->status,
                    ];
                });

        } catch (\Throwable $e) {
            report($e);
        }

        return response()->json([
            'stats' => [
                'total_plans' => $totalPlans,
                'draft_plans' => $draftPlans,
                'pending_plans' => $pendingPlans,
                'approved_plans' => $approvedPlans,
                'rejected_plans' => $rejectedPlans,
                'this_week_plans' => $thisWeekPlans,
                'awaiting_my_review' => $awaitingMyReview,
                'awaiting_approval' => $awaitingApproval,
                'coverage_pct' => $coveragePct,
                'not_covered_count' => $notCoveredCount,
                'status_breakdown' => $statusBreakdown,
                'is_teacher' => (bool) $staff,
            ],
            'recent_list' => $recentList,
        ]);
    }
}
