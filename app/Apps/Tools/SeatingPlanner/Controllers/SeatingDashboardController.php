<?php

declare(strict_types=1);

namespace App\Apps\Tools\SeatingPlanner\Controllers;

use App\Apps\Tools\SeatingPlanner\Models\ExamHall;
use App\Apps\Tools\SeatingPlanner\Models\SeatingPlan;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SeatingDashboardController extends Controller
{
    public function index(Request $request): View
    {
        $halls = ExamHall::query();

        $stats = [
            'total_halls'    => (clone $halls)->count(),
            'active_halls'   => (clone $halls)->where('is_active', true)->count(),
            'total_capacity' => (int) (clone $halls)->where('is_active', true)->sum('capacity'),
            'total_plans'    => SeatingPlan::count(),
        ];

        $recentPlans = SeatingPlan::with('exam')
            ->orderByDesc('created_at')
            ->take(5)
            ->get();

        return view('apps.tools.seating-planner.index', compact('stats', 'recentPlans'));
    }
}
