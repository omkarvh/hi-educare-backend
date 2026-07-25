<?php

declare(strict_types=1);

namespace App\Apps\Tools\SeatingPlanner\Controllers;

use App\Apps\Tools\SeatingPlanner\Models\ExamHall;
use App\Apps\Tools\SeatingPlanner\Models\SeatingAllocation;
use App\Apps\Tools\SeatingPlanner\Models\SeatingPlan;
use App\Apps\Tools\SeatingPlanner\Services\SeatingGeneratorService;
use App\Apps\Tools\SeatingPlanner\Support\HallGrid;
use App\Http\Controllers\Controller;
use App\Models\SchoolClass;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use RuntimeException;

class SeatingGeneratorController extends Controller
{
    public function __construct(private readonly SeatingGeneratorService $generator)
    {
    }

    /**
     * Run / re-run the generator, then drop into the editor.
     */
    public function generate(SeatingPlan $plan): RedirectResponse
    {
        try {
            $stats = $this->generator->generate($plan);
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()
            ->route('school.apps.seating.plans.editor', $plan)
            ->with('success', "Seated {$stats['students']} students across {$stats['halls']} hall(s).");
    }

    /**
     * The per-hall grid editor.
     */
    public function editor(SeatingPlan $plan): View
    {
        $plan->load(['exam', 'halls']);

        $allocations = $plan->allocations()->get();

        // Class colour legend (stable order by class id).
        $classIds = $allocations->pluck('class_id_snapshot')->filter()->unique()->values();
        $classes  = SchoolClass::whereIn('id', $classIds)->get()->keyBy('id');
        $colorMap = [];
        foreach ($classIds as $i => $cid) {
            $colorMap[$cid] = $i % count(self::PALETTE);
        }

        $byHall = $allocations->groupBy('hall_id');

        $halls = $plan->halls->map(function (ExamHall $hall) use ($byHall) {
            $allocs = $byHall->get($hall->id, collect());
            return [
                'hall'  => $hall,
                'grid'  => HallGrid::build($hall, $allocs),
                'count' => $allocs->count(),
            ];
        });

        return view('apps.tools.seating-planner.plans.editor', [
            'plan'     => $plan,
            'halls'    => $halls,
            'classes'  => $classes,
            'colorMap' => $colorMap,
            'palette'  => self::PALETTE,
        ]);
    }

    /**
     * Move a student to a target seat, swapping occupants if the seat is taken.
     */
    public function reseat(Request $request, SeatingPlan $plan): JsonResponse
    {
        if ($plan->isFinalized()) {
            return response()->json(['error' => 'Plan is finalized.'], 423);
        }

        $data = $request->validate([
            'allocation_id' => 'required|integer',
            'hall_id'       => 'required|integer',
            'seat_label'    => 'required|string|max:30',
            'row_no'        => 'required|integer|min:1',
            'column_no'     => 'required|integer|min:1',
            'position_no'   => 'required|integer|min:1',
            'seat_no'       => 'required|integer|min:1',
        ]);

        if (! $plan->halls->contains('id', (int) $data['hall_id'])) {
            return response()->json(['error' => 'Target hall is not part of this plan.'], 422);
        }

        $source = $plan->allocations()->find($data['allocation_id']);
        if (! $source) {
            return response()->json(['error' => 'Student not found in this plan.'], 404);
        }
        if ($source->is_locked) {
            return response()->json(['error' => 'That student’s seat is locked.'], 422);
        }

        $target = $plan->allocations()
            ->where('hall_id', $data['hall_id'])
            ->where('seat_label', $data['seat_label'])
            ->first();

        if ($target && $target->id === $source->id) {
            return response()->json(['ok' => true]); // dropped on itself
        }
        if ($target && $target->is_locked) {
            return response()->json(['error' => 'The target seat is locked.'], 422);
        }

        $srcOld = [
            'hall_id'     => $source->hall_id,
            'seat_label'  => $source->seat_label,
            'row_no'      => $source->row_no,
            'column_no'   => $source->column_no,
            'position_no' => $source->position_no,
            'seat_no'     => $source->seat_no,
        ];

        $tgtNew = [
            'hall_id'     => (int) $data['hall_id'],
            'seat_label'  => $data['seat_label'],
            'row_no'      => (int) $data['row_no'],
            'column_no'   => (int) $data['column_no'],
            'position_no' => (int) $data['position_no'],
            'seat_no'     => (int) $data['seat_no'],
        ];

        DB::transaction(function () use ($source, $target, $srcOld, $tgtNew) {
            if ($target) {
                // Park the source on a temp label to dodge the unique index, then swap.
                $source->update(['seat_label' => 'TMP-' . $source->id]);
                $target->update($srcOld);
                $source->update($tgtNew);
            } else {
                $source->update($tgtNew);
            }
        });

        return response()->json(['ok' => true, 'swapped' => (bool) $target]);
    }

    /**
     * Lock / unlock a single seat so regenerate-driven shuffles won't move it.
     */
    public function toggleLock(Request $request, SeatingPlan $plan): JsonResponse
    {
        $data = $request->validate(['allocation_id' => 'required|integer']);

        $alloc = $plan->allocations()->find($data['allocation_id']);
        if (! $alloc) {
            return response()->json(['error' => 'Seat not found.'], 404);
        }

        $alloc->update(['is_locked' => ! $alloc->is_locked]);

        return response()->json(['ok' => true, 'is_locked' => $alloc->is_locked]);
    }

    /** Distinct, print-safe colours cycled per class. */
    private const PALETTE = [
        '#cfe2ff', '#d1e7dd', '#fff3cd', '#f8d7da', '#e2d9f3',
        '#d2f4ea', '#ffe5d0', '#dee2e6', '#cff4fc', '#f7d6e0',
    ];
}
