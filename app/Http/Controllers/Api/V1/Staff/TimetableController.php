<?php

namespace App\Http\Controllers\Api\V1\Staff;

use App\Http\Controllers\Controller;
use App\Models\Timetable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;

class TimetableController extends Controller
{
    public function index(Request $request)
    {
        $user = Auth::user();
        $staff = $user->staff;

        if (!$staff) {
            return response()->json(['data' => (object)[]]); // User is not a staff member
        }

        try {
            // Scope to the school's current academic session so prior years' grids don't leak in.
            $sessionId = optional($user->school)->currentSession()?->id;

            // Fetch timetable entries for the logged-in staff member
            $timetableEntries = Timetable::where('staff_id', $staff->id)
                ->when($sessionId, fn($q) => $q->where('academic_session_id', $sessionId))
                ->with(['timeSlot', 'subject', 'section.schoolClass']) // Load necessary relationships
                ->get()
                // N4: Filter out entries with missing/orphaned relationships
                ->filter(fn($entry) => $entry->timeSlot && $entry->subject && $entry->section && $entry->section->schoolClass)
                ->sortBy('timeSlot.start_time') // Sort periods by start time
                ->groupBy('day_of_week');     // Group the entire collection by day

            // Format the response for the app
            $formattedTimetable = $timetableEntries->map(function ($dayEntries) {
                return $dayEntries->map(function ($entry) {
                    return [
                        'start_time'   => Carbon::parse($entry->timeSlot->start_time)->format('h:i A'),
                        'end_time'     => Carbon::parse($entry->timeSlot->end_time)->format('h:i A'),
                        'subject'      => $entry->subject->name,
                        'class_name'   => $entry->section->schoolClass->name,
                        'section_name' => $entry->section->name,
                    ];
                })->values(); // Reset keys for the nested list
            });

            // Ensure empty result is an object {}, not []
            $responseData = $formattedTimetable->isEmpty() ? (object)[] : $formattedTimetable;

            return response()->json(['data' => $responseData]);
        } catch (\Exception $e) {
            \Log::error('Timetable API error: ' . $e->getMessage());
            return response()->json(['data' => (object)[], 'error' => 'Failed to load timetable.'], 500);
        }
    }
}
