<?php

namespace App\Http\Controllers\School\Transport;

use App\Http\Controllers\Controller;
use App\Models\RouteStop;
use App\Models\TransportRoute;
use App\Services\TransportFeeService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class RouteStopController extends Controller
{
    protected TransportFeeService $transportFeeService;

    public function __construct(TransportFeeService $transportFeeService)
    {
        $this->transportFeeService = $transportFeeService;
    }

    public function store(Request $request, TransportRoute $route)
    {
        // Normalize time format to H:i
        if ($request->filled('pickup_time')) {
            $request->merge(['pickup_time' => \Carbon\Carbon::parse($request->pickup_time)->format('H:i')]);
        }
        if ($request->filled('drop_time')) {
            $request->merge(['drop_time' => \Carbon\Carbon::parse($request->drop_time)->format('H:i')]);
        }

        $validated = $request->validate([
            'name'        => 'required|string|max:255',
            'latitude'    => 'required|numeric',
            'longitude'   => 'required|numeric',
            'fare'        => 'nullable|numeric|min:0',
            'pickup_time' => 'nullable|date_format:H:i',
            'drop_time'   => 'nullable|date_format:H:i',
        ]);

        try {
            $validated['stop_order'] = $route->stops()->count() + 1;
            $validated['fare'] = $validated['fare'] ?? 0;

            $route->stops()->create($validated);

            return back()->with('success', 'Stop added successfully.');
        } catch (\Exception $e) {
            Log::error('Route Stop Store Error: ' . $e->getMessage());
            return back()->withInput()->with('error', 'Failed to add stop. Please try again.');
        }
    }

    public function update(Request $request, RouteStop $stop)
    {
        // Security: RouteStop has no BelongsToSchool — verify via parent route
        if ($stop->route->school_id !== auth()->user()->school_id) {
            abort(403, 'Unauthorized action.');
        }

        // Normalize time format to H:i
        if ($request->filled('pickup_time')) {
            $request->merge(['pickup_time' => \Carbon\Carbon::parse($request->pickup_time)->format('H:i')]);
        }
        if ($request->filled('drop_time')) {
            $request->merge(['drop_time' => \Carbon\Carbon::parse($request->drop_time)->format('H:i')]);
        }

        $validated = $request->validate([
            'name'        => 'required|string|max:255',
            'latitude'    => 'required|numeric',
            'longitude'   => 'required|numeric',
            'fare'        => 'nullable|numeric|min:0',
            'pickup_time' => 'nullable|date_format:H:i',
            'drop_time'   => 'nullable|date_format:H:i',
        ]);

        try {
            $validated['fare'] = $validated['fare'] ?? 0;

            // Check if fare is changing and students have existing fee items
            $fareChanged = ((float) $validated['fare']) !== ((float) $stop->fare);
            $assignedCount = $this->transportFeeService->getAssignedFeeStudentCountForStop($stop);

            $stop->update($validated);

            $message = 'Stop updated successfully.';
            if ($fareChanged && $assignedCount > 0) {
                $message .= " ⚠️ Note: {$assignedCount} student(s) already have transport fees at the previous fare. " .
                    "This fare change only applies to newly assigned students.";
            }

            return back()->with('success', $message);
        } catch (\Exception $e) {
            Log::error('Route Stop Update Error: ' . $e->getMessage());
            return back()->with('error', 'Failed to update stop. Please try again.');
        }
    }

    public function destroy(RouteStop $stop)
    {
        // Security
        if ($stop->route->school_id !== auth()->user()->school_id) {
            abort(403, 'Unauthorized action.');
        }

        // HARD BLOCK: Cannot delete stop with existing fee assignments
        if ($this->transportFeeService->hasTransportFeesForStop($stop)) {
            $count = $this->transportFeeService->getAssignedFeeStudentCountForStop($stop);
            return back()->with('error',
                "🚫 Cannot delete this stop. {$count} student(s) have transport fee records linked to it. " .
                "Unassign all students and clear their fees first."
            );
        }

        try {
            $stop->delete();
            return back()->with('success', 'Stop deleted successfully.');
        } catch (\Exception $e) {
            Log::error('Route Stop Delete Error: ' . $e->getMessage());
            return back()->with('error', 'Failed to delete stop. Please try again.');
        }
    }
}
