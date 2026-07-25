<?php

namespace App\Http\Controllers\School\Academics;

use App\Http\Controllers\Controller;
use App\Models\TimeSlot;
use Illuminate\Http\Request;
use Yajra\DataTables\Facades\DataTables;
use Carbon\Carbon;

class TimeSlotController extends Controller
{
    public function index(Request $request)
    {
        if ($request->ajax()) {
            $query = TimeSlot::query();

            return DataTables::of($query)
                ->addIndexColumn()
                ->editColumn('start_time', function ($row) {
                    return Carbon::parse($row->start_time)->format('h:i A');
                })
                ->editColumn('end_time', function ($row) {
                    return Carbon::parse($row->end_time)->format('h:i A');
                })
                ->addColumn('type_label', function ($row) {
                    return $row->type === 'break'
                        ? '<span class="badge badge-warning">Break</span>'
                        : '<span class="badge badge-info">Teaching</span>';
                })
                ->addColumn('actions', function ($row) {
                    $btn = '<a href="' . route('school.time-slots.edit', $row->id) . '" class="btn btn-xs btn-info mr-1">Edit</a>';
                    $btn .= '<form action="' . route('school.time-slots.destroy', $row->id) . '" method="POST" class="d-inline">
                                ' . csrf_field() . '
                                ' . method_field('DELETE') . '
                                <button type="submit" class="btn btn-xs btn-danger" onclick="return confirm(\'Are you sure?\')">Delete</button>
                            </form>';
                    return $btn;
                })
                ->rawColumns(['actions', 'type_label'])
                ->make(true);
        }

        return view('school.academics.time-slots.index');
    }

    public function create()
    {
        return view('school.academics.time-slots.create');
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
            'name' => 'required|string|max:255',
            'type' => 'nullable|in:teaching,break',
            'start_time' => 'required|date_format:H:i',
            'end_time' => 'required|date_format:H:i|after:start_time',
        ]);

        $schoolId = auth()->user()->school_id;

        TimeSlot::create([
            'name' => $request->name,
            'type' => $request->input('type', 'teaching'),
            'start_time' => $request->start_time,
            'end_time' => $request->end_time,
            'academic_session_id' => optional(auth()->user()->school)->currentSession()?->id,
            'sort_order' => (int) TimeSlot::where('school_id', $schoolId)->max('sort_order') + 1,
        ]);
        return redirect()->route('school.time-slots.index')->with('success', 'Time slot created successfully.');
    }

    public function edit(TimeSlot $timeSlot)
    {
        return view('school.academics.time-slots.edit', compact('timeSlot'));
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
        return redirect()->route('school.time-slots.index')->with('success', 'Time slot updated successfully.');
    }

    public function destroy(TimeSlot $timeSlot)
    {
        // Check for linked timetable entries
        $timetableCount = \App\Models\Timetable::where('time_slot_id', $timeSlot->id)->count();
        if ($timetableCount > 0) {
            return redirect()->route('school.time-slots.index')
                ->with('error', "Cannot delete \"{$timeSlot->name}\" — it is used in {$timetableCount} timetable entries. Clear those first.");
        }

        $timeSlot->delete();
        return redirect()->route('school.time-slots.index')->with('success', 'Time slot deleted successfully.');
    }
}
