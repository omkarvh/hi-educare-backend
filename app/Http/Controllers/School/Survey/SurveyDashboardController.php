<?php

declare(strict_types=1);

namespace App\Http\Controllers\School\Survey;

use App\Enums\Survey\SurveyStatus;
use App\Http\Controllers\Controller;
use App\Models\Survey\FeedbackAction;
use App\Models\Survey\Survey;
use App\Models\Survey\SurveyResponse;
use App\Support\AcademicContext;
use Illuminate\Contracts\View\View;

/**
 * Feedback & Surveys — landing dashboard + guide (mirrors the Assessment module's
 * Dashboard/Guide pair). Tenant isolation is handled by BelongsToSchool; figures
 * follow the pinned academic session like the rest of the module.
 */
class SurveyDashboardController extends Controller
{
    public function index(): View
    {
        $sessionId = AcademicContext::effectiveId();
        $scoped = fn () => Survey::query()->forSession($sessionId);

        // Response rate is averaged over published surveys that actually invited someone.
        $published = $scoped()->where('status', SurveyStatus::Published->value)
            ->withCount(['invitations', 'responses'])->get();
        $withInvites = $published->where('invitations_count', '>', 0);
        $avgRate = $withInvites->isNotEmpty()
            ? round($withInvites->avg(fn ($s) => $s->responses_count / $s->invitations_count) * 100)
            : null;

        $stats = [
            'total'         => $scoped()->count(),
            'published'     => $scoped()->where('status', SurveyStatus::Published->value)->count(),
            'draft'         => $scoped()->where('status', SurveyStatus::Draft->value)->count(),
            'responses'     => SurveyResponse::whereHas('survey', fn ($q) => $q->forSession($sessionId))->count(),
            'avg_rate'      => $avgRate,
            'open_feedback' => FeedbackAction::open()->count(),
        ];

        $recent = $scoped()
            ->withCount(['questions', 'invitations', 'responses'])
            ->latest()
            ->limit(6)
            ->get();

        $openFeedback = FeedbackAction::open()
            ->with('survey')
            ->orderByRaw("FIELD(priority,'urgent','high','normal','low')")
            ->latest()
            ->limit(5)
            ->get();

        return view('school.survey.dashboard', compact('stats', 'recent', 'openFeedback'));
    }

    public function guide(): View
    {
        return view('school.survey.guide');
    }
}
