<?php

declare(strict_types=1);

namespace App\Apps\Tools\SeatingPlanner\Controllers;

use App\Apps\Tools\SeatingPlanner\Models\ExamHall;
use App\Apps\Tools\SeatingPlanner\Models\SeatingPlanHall;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ExamHallController extends Controller
{
    public function index(Request $request): View
    {
        $halls = ExamHall::orderBy('name')->get();

        return view('apps.tools.seating-planner.halls.index', compact('halls'));
    }

    public function create(): View
    {
        $hall = new ExamHall(['rows' => 6, 'columns' => 5, 'seats_per_position' => 1, 'is_active' => true]);

        return view('apps.tools.seating-planner.halls.form', [
            'hall'   => $hall,
            'action' => route('school.apps.seating.halls.store'),
            'method' => 'POST',
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $data['capacity'] = $this->capacityFor($data);
        $data['created_by'] = $request->user()->id;

        ExamHall::create($data);

        return redirect()->route('school.apps.seating.halls.index')
            ->with('success', 'Hall added successfully.');
    }

    public function edit(ExamHall $hall): View
    {
        return view('apps.tools.seating-planner.halls.form', [
            'hall'   => $hall,
            'action' => route('school.apps.seating.halls.update', $hall),
            'method' => 'PUT',
        ]);
    }

    public function update(Request $request, ExamHall $hall): RedirectResponse
    {
        $data = $this->validated($request);
        $data['capacity'] = $this->capacityFor($data);

        $hall->update($data);

        return redirect()->route('school.apps.seating.halls.index')
            ->with('success', 'Hall updated successfully.');
    }

    public function destroy(ExamHall $hall): RedirectResponse
    {
        // Block deletion when the hall is referenced by any plan.
        if (SeatingPlanHall::where('hall_id', $hall->id)->exists()) {
            return back()->with('error', 'Cannot delete a hall that is used in a seating plan.');
        }

        $hall->delete();

        return redirect()->route('school.apps.seating.halls.index')
            ->with('success', 'Hall deleted.');
    }

    public function toggle(ExamHall $hall): RedirectResponse
    {
        $hall->update(['is_active' => ! $hall->is_active]);

        return back()->with('success', 'Hall status updated.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request): array
    {
        return $request->validate([
            'name'               => 'required|string|max:150',
            'code'               => 'nullable|string|max:30',
            'building'           => 'nullable|string|max:120',
            'floor'              => 'nullable|string|max:60',
            'rows'               => 'required|integer|min:1|max:100',
            'columns'            => 'required|integer|min:1|max:100',
            'seats_per_position' => 'required|integer|min:1|max:5',
            'is_active'          => 'nullable|boolean',
            'notes'              => 'nullable|string|max:500',
        ]) + ['is_active' => (bool) $request->boolean('is_active')];
    }

    /**
     * @param array<string, mixed> $data
     */
    private function capacityFor(array $data): int
    {
        return max(0, (int) $data['rows'] * (int) $data['columns'] * max(1, (int) $data['seats_per_position']));
    }
}
