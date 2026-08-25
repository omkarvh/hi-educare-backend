<?php

namespace App\Http\Controllers\School\Academics;

use App\Http\Controllers\Controller;
use App\Models\PeriodSet;
use App\Models\TimeSlot;
use Illuminate\Http\Request;
use Carbon\Carbon;

/**
 * Period (time slot) CRUD. Every period belongs to a {@see PeriodSet} (a shift);
 * the periods are created, edited and reordered inline on the Period Sets manager
 * ({@see PeriodSetController::index()}), which is where all actions redirect back to.
 */
class TimeSlotController extends Controller
{
    /** The old standalone period list is superseded by the Period Sets manager. */
    public function index(Request $request)
    {
        return redirect()->route('school.period-sets.index');
    }

    public function store(Request $request)
    {
        // Normalize time format to H:i (stripping seconds if present)
        if ($request->filled('start_time')) {
            $request->merge(['start_time' => Carbon::parse($request->start_time)->format('H:i')]);
        }
        if ($request->filled('end_time')) {
            $request->merge(['end_time' => Carbon::parse($request->end_time)->format('H:i')]);
        }

        $request->validate([
            'period_set_id' => 'required|integer',
            'name' => 'required|string|max:255',
            'type' => 'nullable|in:teaching,break',
            'start_time' => 'required|date_format:H:i',
            'end_time' => 'required|date_format:H:i|after:start_time',
        ]);

        // SchoolScope on PeriodSet guarantees the set is this tenant's (404 otherwise).
        $set = PeriodSet::findOrFail($request->period_set_id);

        TimeSlot::create([
            'name' => $request->name,
            'type' => $request->input('type', 'teaching'),
            'start_time' => $request->start_time,
            'end_time' => $request->end_time,
            'period_set_id' => $set->id,
            'academic_session_id' => optional(auth()->user()->school)->currentSession()?->id,
            // Append to the end of THIS set's periods.
            'sort_order' => (int) TimeSlot::where('period_set_id', $set->id)->max('sort_order') + 1,
        ]);

        return redirect()->route('school.period-sets.index')->with('success', "Period \"{$request->name}\" added.");
    }

    public function update(Request $request, TimeSlot $timeSlot)
    {
        // Normalize time format to H:i (stripping seconds if present)
        if ($request->filled('start_time')) {
            $request->merge(['start_time' => Carbon::parse($request->start_time)->format('H:i')]);
        }
        if ($request->filled('end_time')) {
            $request->merge(['end_time' => Carbon::parse($request->end_time)->format('H:i')]);
        }

        $request->validate([
            'name' => 'required|string|max:255',
            'type' => 'nullable|in:teaching,break',
            'start_time' => 'required|date_format:H:i',
            'end_time' => 'required|date_format:H:i|after:start_time',
        ]);
        $timeSlot->update([
            'name' => $request->name,
            'type' => $request->input('type', 'teaching'),
            'start_time' => $request->start_time,
            'end_time' => $request->end_time,
        ]);
        return redirect()->route('school.period-sets.index')->with('success', 'Period updated.');
    }

    public function destroy(TimeSlot $timeSlot)
    {
        // Check for linked timetable entries
        $timetableCount = \App\Models\Timetable::where('time_slot_id', $timeSlot->id)->count();
        if ($timetableCount > 0) {
            return redirect()->route('school.period-sets.index')
                ->with('error', "Cannot delete \"{$timeSlot->name}\" — it is used in {$timetableCount} timetable entries. Clear those first.");
        }

        $timeSlot->delete();
        return redirect()->route('school.period-sets.index')->with('success', 'Period deleted.');
    }
}
