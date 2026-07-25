<?php

namespace App\Http\Controllers\School\Assessment;

use App\Enums\Assessment\OccurrenceStatus;
use App\Http\Controllers\Controller;
use App\Models\Assessment;
use App\Models\AssessmentOccurrence;
use App\Models\AssessmentResult;
use App\Support\AcademicContext;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

/**
 * Continuous Assessment — landing dashboard + guide.
 */
class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        // Teachers see their own numbers; admins/coordinators see the whole school.
        $scopeOwn = !$user->can('assessment.marks.publish');
        $staffId = optional($user->staff)->id;

        // Strict session scope: pinned session > current session (null = unscoped).
        $sessionId = AcademicContext::effectiveId();
        $ownAssessment = fn ($q) => $q->forSession($sessionId)
            ->when($scopeOwn, fn ($qq) => $qq->where('created_by', $staffId));

        $occBase = AssessmentOccurrence::whereHas('assessment', $ownAssessment);

        $avgPct = AssessmentResult::query()
            ->whereNotNull('marks_obtained')
            ->where('attendance_status', 'present')
            ->whereHas('occurrence.assessment', $ownAssessment)
            ->avg('percentage');

        $stats = [
            'assessments' => Assessment::query()->where($ownAssessment)->count(),
            'sittings'    => (clone $occBase)->count(),
            'published'   => (clone $occBase)->where('status', OccurrenceStatus::Published->value)->count(),
            'avg_pct'     => $avgPct !== null ? round((float) $avgPct, 1) : null,
        ];

        $recent = Assessment::query()
            ->where($ownAssessment)
            ->with(['subject', 'schoolClass', 'section'])
            ->withCount('occurrences')
            ->latest()
            ->limit(6)
            ->get();

        return view('school.assessment.dashboard', compact('stats', 'recent'));
    }

    public function guide(): View
    {
        return view('school.assessment.guide');
    }
}
