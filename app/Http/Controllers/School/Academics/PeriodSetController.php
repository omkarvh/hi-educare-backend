<?php

namespace App\Http\Controllers\School\Academics;

use App\Http\Controllers\Controller;
use App\Models\PeriodSet;
use App\Models\SchoolClass;
use App\Models\TimeSlot;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * Manage "Period Sets" (shifts) — named collections of periods that classes follow.
 *
 * A school can run e.g. a Morning Shift and an Evening Shift with different period
 * timings; each class points at one set (or the school default). Period CRUD lives
 * in {@see TimeSlotController} (each slot carries a period_set_id); this controller
 * owns the sets themselves, their ordering, duplication, and class assignment.
 */
class PeriodSetController extends Controller
{
    /** The manager page: every set with its periods, plus class-assignment state. */
    public function index()
    {
        $schoolId = Auth::user()->school_id;

        $sets = PeriodSet::with(['timeSlots'])
            ->orderBy('is_default', 'desc')
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        // Classes for the assignment UI, ordered by level, with the set each follows.
        $classes = SchoolClass::orderedByLevel()->get(['id', 'name', 'period_set_id']);

        // How many classes each set is assigned to (NULL = the default set's implicit members).
        $assignedCounts = $classes->groupBy('period_set_id')->map->count();
        $defaultSet = $sets->firstWhere('is_default', true);
        $unassignedCount = $classes->whereNull('period_set_id')->count();

        return view('school.academics.period-sets.index', compact(
            'sets',
            'classes',
            'assignedCounts',
            'defaultSet',
            'unassignedCount'
        ));
    }

    /** Create a new period set. The first set a school creates becomes its default. */
    public function store(Request $request)
    {
        $data = $request->validate([
            'name'        => 'required|string|max:100',
            'description' => 'nullable|string|max:255',
        ]);

        $schoolId = Auth::user()->school_id;
        $isFirst  = !PeriodSet::where('school_id', $schoolId)->exists();

        PeriodSet::create([
            'name'        => $data['name'],
            'description' => $data['description'] ?? null,
            'is_default'  => $isFirst, // a school always needs exactly one default
            'sort_order'  => (int) PeriodSet::where('school_id', $schoolId)->max('sort_order') + 1,
        ]);

        return redirect()->route('school.period-sets.index')
            ->with('success', "Period set \"{$data['name']}\" created.");
    }

    /**
     * Quick Period Setup: generate a whole set of periods from a few inputs
     * (start time, count, period length, up to two breaks) instead of adding each
     * period by hand. Mirrors the Fee/Exam Setup Wizard "one drawer" pattern.
     */
    public function generate(Request $request)
    {
        $data = $request->validate([
            'name'           => 'required|string|max:100',
            'description'    => 'nullable|string|max:255',
            'start_time'     => 'required|date_format:H:i',
            'period_count'   => 'required|integer|min:1|max:15',
            'period_minutes' => 'required|integer|min:5|max:240',
            'break1_after'   => 'nullable|integer|min:1|max:15',
            'break1_minutes' => 'nullable|integer|min:1|max:120',
            'break1_label'   => 'nullable|string|max:50',
            'break2_after'   => 'nullable|integer|min:1|max:15',
            'break2_minutes' => 'nullable|integer|min:1|max:120',
            'break2_label'   => 'nullable|string|max:50',
        ]);

        $schoolId  = Auth::user()->school_id;
        $sessionId = optional(Auth::user()->school)->currentSession()?->id;

        // Breaks keyed by the period index they follow.
        $breaks = [];
        if (!empty($data['break1_after']) && !empty($data['break1_minutes'])) {
            $breaks[(int) $data['break1_after']][] = ['label' => $data['break1_label'] ?: 'Break', 'minutes' => (int) $data['break1_minutes']];
        }
        if (!empty($data['break2_after']) && !empty($data['break2_minutes'])) {
            $breaks[(int) $data['break2_after']][] = ['label' => $data['break2_label'] ?: 'Lunch Break', 'minutes' => (int) $data['break2_minutes']];
        }

        DB::transaction(function () use ($data, $schoolId, $sessionId, $breaks) {
            $isFirst = !PeriodSet::where('school_id', $schoolId)->exists();
            $set = PeriodSet::create([
                'name'        => $data['name'],
                'description' => $data['description'] ?? null,
                'is_default'  => $isFirst,
                'sort_order'  => (int) PeriodSet::where('school_id', $schoolId)->max('sort_order') + 1,
            ]);

            $cursor = Carbon::createFromFormat('H:i', $data['start_time']);
            $order  = 0;

            for ($i = 1; $i <= (int) $data['period_count']; $i++) {
                $end = (clone $cursor)->addMinutes((int) $data['period_minutes']);
                TimeSlot::create([
                    'name'                => 'Period ' . $i,
                    'type'                => 'teaching',
                    'start_time'          => $cursor->format('H:i'),
                    'end_time'            => $end->format('H:i'),
                    'period_set_id'       => $set->id,
                    'academic_session_id' => $sessionId,
                    'sort_order'          => $order++,
                ]);
                $cursor = $end;

                // Drop in any break scheduled after this period.
                foreach (($breaks[$i] ?? []) as $br) {
                    $bEnd = (clone $cursor)->addMinutes($br['minutes']);
                    TimeSlot::create([
                        'name'                => $br['label'],
                        'type'                => 'break',
                        'start_time'          => $cursor->format('H:i'),
                        'end_time'            => $bEnd->format('H:i'),
                        'period_set_id'       => $set->id,
                        'academic_session_id' => $sessionId,
                        'sort_order'          => $order++,
                    ]);
                    $cursor = $bEnd;
                }
            }
        });

        return redirect()->route('school.period-sets.index')
            ->with('success', "Generated \"{$data['name']}\" — {$data['period_count']} periods. Fine-tune any timing below.");
    }

    /** Rename / re-describe a set, or make it the school's default. */
    public function update(Request $request, PeriodSet $periodSet)
    {
        $data = $request->validate([
            'name'        => 'required|string|max:100',
            'description' => 'nullable|string|max:255',
            'is_default'  => 'nullable|boolean',
        ]);

        DB::transaction(function () use ($data, $periodSet) {
            // Promoting this set to default demotes whichever set was default before —
            // a school must always have exactly one.
            if (!empty($data['is_default']) && !$periodSet->is_default) {
                PeriodSet::where('school_id', $periodSet->school_id)
                    ->where('id', '!=', $periodSet->id)
                    ->update(['is_default' => false]);
            }

            $periodSet->update([
                'name'        => $data['name'],
                'description' => $data['description'] ?? null,
                'is_default'  => !empty($data['is_default']) ? true : $periodSet->is_default,
            ]);
        });

        return redirect()->route('school.period-sets.index')->with('success', 'Period set updated.');
    }

    /**
     * Delete a set. Guarded: the default set and any set that still holds periods
     * cannot be deleted (delete/move its periods first), so classes never silently
     * lose their shift. Classes assigned to a deletable set fall back to the default.
     */
    public function destroy(PeriodSet $periodSet)
    {
        if ($periodSet->is_default) {
            return redirect()->route('school.period-sets.index')
                ->with('error', 'The default period set cannot be deleted. Make another set the default first.');
        }

        $periodCount = $periodSet->timeSlots()->count();
        if ($periodCount > 0) {
            return redirect()->route('school.period-sets.index')
                ->with('error', "\"{$periodSet->name}\" still has {$periodCount} period(s). Remove or move them before deleting the set.");
        }

        DB::transaction(function () use ($periodSet) {
            // Detach classes so they fall back to the default set (FK is nullOnDelete,
            // but doing it explicitly keeps the intent clear).
            SchoolClass::where('period_set_id', $periodSet->id)->update(['period_set_id' => null]);
            $periodSet->delete();
        });

        return redirect()->route('school.period-sets.index')
            ->with('success', "Period set \"{$periodSet->name}\" deleted.");
    }

    /** Clone a set and all of its periods into a new "(copy)" set (never the default). */
    public function duplicate(PeriodSet $periodSet)
    {
        $schoolId = Auth::user()->school_id;

        DB::transaction(function () use ($periodSet, $schoolId) {
            $copy = PeriodSet::create([
                'name'        => $this->uniqueCopyName($schoolId, $periodSet->name),
                'description' => $periodSet->description,
                'is_default'  => false,
                'sort_order'  => (int) PeriodSet::where('school_id', $schoolId)->max('sort_order') + 1,
            ]);

            foreach ($periodSet->timeSlots as $slot) {
                TimeSlot::create([
                    'name'                => $slot->name,
                    'type'                => $slot->type,
                    'start_time'          => $slot->start_time,
                    'end_time'            => $slot->end_time,
                    'sort_order'          => $slot->sort_order,
                    'period_set_id'       => $copy->id,
                    'academic_session_id' => $slot->academic_session_id,
                ]);
            }
        });

        return redirect()->route('school.period-sets.index')
            ->with('success', "Duplicated \"{$periodSet->name}\" — adjust the copy's timings as needed.");
    }

    /** A "<name> (copy)" that doesn't collide with an existing set in the school. */
    private function uniqueCopyName(int $schoolId, string $base): string
    {
        $name = $base . ' (copy)';
        $i = 2;
        while (PeriodSet::where('school_id', $schoolId)->where('name', $name)->exists()) {
            $name = $base . " (copy {$i})";
            $i++;
        }
        return $name;
    }

    /** AJAX: persist the drag-reordered period order within a set. */
    public function reorder(Request $request, PeriodSet $periodSet)
    {
        $data = $request->validate([
            'order'   => 'required|array',
            'order.*' => 'integer',
        ]);

        // Only reorder slots that actually belong to THIS set (guards against a
        // tampered payload moving another set's / school's slots).
        $ownIds = $periodSet->timeSlots()->pluck('id')->map(fn($id) => (int) $id)->all();

        DB::transaction(function () use ($data, $ownIds, $periodSet) {
            $order = 0;
            foreach ($data['order'] as $slotId) {
                if (in_array((int) $slotId, $ownIds, true)) {
                    TimeSlot::where('id', $slotId)
                        ->where('period_set_id', $periodSet->id)
                        ->update(['sort_order' => $order++]);
                }
            }
        });

        return response()->json(['ok' => true]);
    }

    /**
     * Set which classes follow this set. Classes ticked here point at this set;
     * classes that were on it but are now unticked fall back to the default (NULL).
     */
    public function assignClasses(Request $request, PeriodSet $periodSet)
    {
        $data = $request->validate([
            'class_ids'   => 'nullable|array',
            'class_ids.*' => 'integer|exists:school_classes,id',
        ]);

        $schoolId = Auth::user()->school_id;
        $chosen   = collect($data['class_ids'] ?? [])->map(fn($id) => (int) $id);

        DB::transaction(function () use ($periodSet, $chosen) {
            // Release classes previously on this set that are no longer chosen.
            SchoolClass::where('period_set_id', $periodSet->id)
                ->when($chosen->isNotEmpty(), fn($q) => $q->whereNotIn('id', $chosen->all()))
                ->update(['period_set_id' => null]);

            // Assign the chosen classes to this set (SchoolScope keeps it in-tenant).
            if ($chosen->isNotEmpty()) {
                SchoolClass::whereIn('id', $chosen->all())->update(['period_set_id' => $periodSet->id]);
            }
        });

        return redirect()->route('school.period-sets.index')
            ->with('success', "Classes updated for \"{$periodSet->name}\".");
    }
}
