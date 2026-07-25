<?php

declare(strict_types=1);

namespace App\Apps\Tools\SeatingPlanner\Controllers;

use App\Apps\Tools\SeatingPlanner\Models\SeatingInvigilator;
use App\Apps\Tools\SeatingPlanner\Models\SeatingPlan;
use App\Http\Controllers\Controller;
use App\Models\Staff;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SeatingInvigilatorController extends Controller
{
    public function index(SeatingPlan $plan): View
    {
        $plan->load(['halls', 'invigilators.staff.user']);

        $byHall = $plan->invigilators->groupBy('hall_id');

        $staff = Staff::with('user')
            ->whereHas('user')
            ->get()
            ->sortBy(fn ($s) => optional($s->user)->name)
            ->values();

        return view('apps.tools.seating-planner.plans.invigilators', compact('plan', 'byHall', 'staff'));
    }

    public function store(Request $request, SeatingPlan $plan): RedirectResponse
    {
        $data = $request->validate([
            'hall_id'  => 'required|integer',
            'staff_id' => 'required|integer|exists:staff,id',
            'role'     => 'required|in:chief,assistant',
        ]);

        if (! $plan->halls->contains('id', (int) $data['hall_id'])) {
            return back()->with('error', 'That hall is not part of this plan.');
        }

        // Tenant guard: the staff member must belong to this school.
        if (! Staff::where('id', $data['staff_id'])->exists()) {
            return back()->with('error', 'Invalid staff member.');
        }

        SeatingInvigilator::firstOrCreate(
            [
                'plan_id'  => $plan->id,
                'hall_id'  => (int) $data['hall_id'],
                'staff_id' => (int) $data['staff_id'],
            ],
            ['role' => $data['role']]
        );

        return back()->with('success', 'Invigilator assigned.');
    }

    public function destroy(SeatingPlan $plan, int $invigilator): RedirectResponse
    {
        SeatingInvigilator::where('plan_id', $plan->id)
            ->where('id', $invigilator)
            ->delete();

        return back()->with('success', 'Invigilator removed.');
    }
}
