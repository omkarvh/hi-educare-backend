<?php

namespace App\Http\Controllers\School\Exam;

use App\Http\Controllers\Controller;
use App\Services\OnlineExam\DifficultyRegistry;
use App\Services\OnlineExam\OnlineExamDashboardService;
use App\Services\OnlineExam\QuestionTypeRegistry;
use Illuminate\Support\Facades\Gate;

/**
 * The module's landing page.
 *
 * Clicking "Online Examinations" used to drop straight into a table of papers,
 * which showed neither the work waiting on a teacher nor anything the module
 * can do. This gathers both.
 */
class OnlineExamDashboardController extends Controller
{
    public function __construct(private readonly OnlineExamDashboardService $dashboard)
    {
    }

    public function index(DifficultyRegistry $difficulty)
    {
        // Base Controller has no AuthorizesRequests trait — Gate::authorize().
        Gate::authorize('exam.online_exam.manage');

        return view('school.exams.online_exam.dashboard', [
            'papers'     => $this->dashboard->paperCounts(),
            'live'       => $this->dashboard->liveNow(),
            'review'     => $this->dashboard->pendingReview(),
            'bank'       => $this->dashboard->questionBank(),
            'turnout'    => $this->dashboard->lowTurnout(),
            'recent'     => $this->dashboard->recentPapers(),
            'practice'   => $this->dashboard->practiceSnapshot(),
            'difficulty' => $difficulty,
        ]);
    }

    /**
     * The illustrated guide: how a paper goes from question bank to result, what
     * the three delivery modes mean, and what happens while a student is sitting.
     *
     * The type and band lists are read from the registries rather than written
     * out, so the guide cannot quietly drift from what the module actually does
     * when a tenth type is added.
     */
    public function guide(QuestionTypeRegistry $types, DifficultyRegistry $difficulty)
    {
        Gate::authorize('exam.online_exam.manage');

        return view('school.exams.online_exam.guide', [
            'types'      => $types->all(),
            'difficulty' => $difficulty,
        ]);
    }
}
