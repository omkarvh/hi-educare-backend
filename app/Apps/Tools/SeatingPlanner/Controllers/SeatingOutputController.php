<?php

declare(strict_types=1);

namespace App\Apps\Tools\SeatingPlanner\Controllers;

use App\Apps\Tools\SeatingPlanner\Models\SeatingPlan;
use App\Apps\Tools\SeatingPlanner\Support\HallGrid;
use App\Http\Controllers\Controller;
use App\Models\School;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;

/**
 * SeatingOutputController — the printable artifacts (DomPDF).
 *
 * Hall chart · door/notice list · invigilator attendance sheet · consolidated
 * student→seat index · bulk-grid seat slips.
 */
class SeatingOutputController extends Controller
{
    public function outputs(SeatingPlan $plan): View
    {
        $plan->load(['exam', 'halls']);
        $seated = $plan->allocations()->count();

        return view('apps.tools.seating-planner.plans.outputs', compact('plan', 'seated'));
    }

    /** Hall-wise seating grid, one hall per page (landscape). */
    public function chart(SeatingPlan $plan)
    {
        $ctx   = $this->context($plan);
        $halls = $plan->halls->map(fn ($hall) => [
            'hall' => $hall,
            'grid' => HallGrid::build($hall, $ctx['byHall']->get($hall->id, collect())),
        ]);

        return $this->pdf('chart', array_merge($ctx, ['halls' => $halls]), 'landscape',
            $this->filename($plan, 'seating-chart'));
    }

    /** Per-hall door list: who sits in this room, roll order. */
    public function doorList(SeatingPlan $plan)
    {
        $ctx   = $this->context($plan);
        $halls = $plan->halls->map(fn ($hall) => [
            'hall'    => $hall,
            'rows'    => $this->sortForList($ctx['byHall']->get($hall->id, collect())),
        ]);

        return $this->pdf('door-list', array_merge($ctx, ['halls' => $halls]), 'portrait',
            $this->filename($plan, 'door-list'));
    }

    /** Per-hall invigilator attendance sheet with signature/absent columns. */
    public function attendance(SeatingPlan $plan)
    {
        $ctx   = $this->context($plan);
        $invig = $plan->invigilators()->with('staff.user')->get()->groupBy('hall_id');
        $halls = $plan->halls->map(fn ($hall) => [
            'hall'         => $hall,
            'rows'         => $this->sortForList($ctx['byHall']->get($hall->id, collect())),
            'invigilators' => $invig->get($hall->id, collect()),
        ]);

        return $this->pdf('attendance', array_merge($ctx, ['halls' => $halls]), 'portrait',
            $this->filename($plan, 'attendance-sheet'));
    }

    /** Consolidated student → hall + seat index, by class then roll. */
    public function index(SeatingPlan $plan)
    {
        $ctx  = $this->context($plan);
        $rows = $ctx['all']
            ->sortBy([
                ['class_id_snapshot', 'asc'],
                fn ($a) => (int) $a->roll_no_snapshot,
            ])
            ->values();

        return $this->pdf('index', array_merge($ctx, ['rows' => $rows]), 'portrait',
            $this->filename($plan, 'seat-index'));
    }

    /** Bulk-grid seat slips: N-up per A4 with cut lines (the day-of artifact). */
    public function slips(Request $request, SeatingPlan $plan)
    {
        $ctx = $this->context($plan);

        // Cut N slips per row; group by hall so a stack belongs to one room.
        $perRow = (int) $request->integer('per_row', 2);
        $perRow = max(1, min(3, $perRow));

        $groups = $ctx['all']
            ->sortBy([
                ['hall_id', 'asc'],
                ['class_id_snapshot', 'asc'],
                fn ($a) => (int) $a->roll_no_snapshot,
            ])
            ->values();

        return $this->pdf('slips', array_merge($ctx, [
            'slips'   => $groups,
            'perRow'  => $perRow,
        ]), 'portrait', $this->filename($plan, 'seat-slips'));
    }

    // ------------------------------------------------------------------

    /**
     * Shared data for every output: the plan, its school, and allocations
     * (eager-loaded with class/section), grouped by hall.
     *
     * @return array{plan: SeatingPlan, school: School|null, all: Collection, byHall: Collection}
     */
    private function context(SeatingPlan $plan): array
    {
        $plan->loadMissing(['exam', 'halls', 'academicSession']);

        $all = $plan->allocations()
            ->with(['schoolClass', 'section', 'hall'])
            ->get();

        return [
            'plan'   => $plan,
            'school' => School::withoutGlobalScopes()->find($plan->school_id),
            'all'    => $all,
            'byHall' => $all->groupBy('hall_id'),
        ];
    }

    /** Sort a hall's allocations by class then numeric roll for list output. */
    private function sortForList(Collection $allocs): Collection
    {
        return $allocs->sortBy([
            ['class_id_snapshot', 'asc'],
            fn ($a) => (int) $a->roll_no_snapshot,
        ])->values();
    }

    private function pdf(string $view, array $data, string $orientation, string $filename)
    {
        return Pdf::loadView("apps.tools.seating-planner.print.{$view}", $data)
            ->setPaper('a4', $orientation)
            ->setOptions(['isHtml5ParserEnabled' => true, 'isRemoteEnabled' => true])
            ->stream($filename);
    }

    private function filename(SeatingPlan $plan, string $kind): string
    {
        $slug = str($plan->name)->slug();

        return "{$slug}-{$kind}.pdf";
    }
}
