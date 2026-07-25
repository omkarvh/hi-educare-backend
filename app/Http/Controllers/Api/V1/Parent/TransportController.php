<?php

namespace App\Http\Controllers\Api\V1\Parent;

use App\Http\Controllers\Controller;
use App\Models\Student;
use App\Models\StudentTransport;
use App\Models\VehicleTracking;
use Illuminate\Http\Request;

class TransportController extends Controller
{
    /**
     * Display the transport tracking page for the currently active student.
     * For API, this returns the initial transport assignment and latest location.
     */
    public function index(Request $request)
    {
        $request->validate(['student_id' => 'required|exists:students,id']);

        $studentId = $request->input('student_id');

        // Security: Verify the authenticated parent/student owns this record
        $user = auth()->user();
        $student = Student::where('id', $studentId)
            ->where('school_id', $user->school_id)
            ->where(function ($query) use ($user) {
                if ($user->user_type === 'parent') {
                    $query->where('guardian_email', $user->email)
                        ->orWhere('parent_email', $user->email);
                } else {
                    $query->where('user_id', $user->id);
                }
            })
            ->firstOrFail();

        // Load transport relationships
        $student->load([
            'transportAssignment.route.vehicle',
            'transportAssignment.route.stops',
            'transportAssignment.stop',
        ]);

        // Check if the student is assigned to any transport
        if (!$student->transportAssignment || !$student->transportAssignment->route || !$student->transportAssignment->route->vehicle) {
            return response()->json([
                'is_assigned' => false,
                'message' => 'Your child is not currently assigned to a school transport route.',
            ]);
        }

        $vehicle = $student->transportAssignment->route->vehicle;
        $transportRoute = $student->transportAssignment->route; // Get the transport route
        $studentAssignedStop = $student->transportAssignment->stop; // Get the specific stop for the student

        // Get the latest known location of the vehicle
        $latestLocation = VehicleTracking::where('vehicle_id', $vehicle->id)
            ->latest('recorded_at')
            ->first();

        // Prepare route stops data from the transportRoute model
        $routeStops = $transportRoute->stops->map(function ($stop) {
            return [
                'id' => $stop->id,
                'name' => $stop->name,
                'latitude' => (float)$stop->latitude,
                'longitude' => (float)$stop->longitude,
                'stop_order' => $stop->stop_order,
                'pickup_time' => $stop->pickup_time ? \Carbon\Carbon::parse($stop->pickup_time)->format('h:i A') : null,
                'drop_time' => $stop->drop_time ? \Carbon\Carbon::parse($stop->drop_time)->format('h:i A') : null,
            ];
        })->sortBy('stop_order')->values();


        return response()->json([
            'is_assigned' => true,
            'student_id' => $student->id,
            'vehicle' => [
                'id' => $vehicle->id,
                'vehicle_number' => $vehicle->vehicle_number,
                'model' => $vehicle->model,
                'driver_name' => $vehicle->driver_name,
                'driver_phone' => $vehicle->driver_phone,
                'tracking_enabled' => (bool)$vehicle->tracking_enabled,
                'latest_location' => $latestLocation ? [
                    'latitude' => (float)$latestLocation->latitude,
                    'longitude' => (float)$latestLocation->longitude,
                    'speed' => (float)$latestLocation->speed,
                    'recorded_at' => $latestLocation->recorded_at->toDateTimeString(),
                ] : null,
            ],
            'route' => [
                'id' => $transportRoute->id, // Use the route ID
                'name' => $transportRoute->name, // Use the route name
                'fare' => (float)$transportRoute->fare,
                'stops' => $routeStops,
            ],
            'assignment_stop' => $studentAssignedStop ? [ // Use the corrected studentAssignedStop variable
                'id' => $studentAssignedStop->id,
                'name' => $studentAssignedStop->name,
                'latitude' => (float)$studentAssignedStop->latitude,
                'longitude' => (float)$studentAssignedStop->longitude,
            ] : null,
        ]);
    }

    /**
     * API endpoint for fetching the latest vehicle location via AJAX.
     * Security: Only returns location if the parent's child is assigned to this vehicle.
     */
    public function getLatestLocation($vehicleId)
    {
        $user = auth()->user();

        // Verify the parent has a child assigned to a route using this vehicle
        $hasAccess = StudentTransport::where('school_id', $user->school_id)
            ->whereHas('route.vehicle', function ($q) use ($vehicleId) {
                $q->where('id', $vehicleId);
            })
            ->whereHas('student', function ($q) use ($user) {
                $q->where('guardian_email', $user->email);
            })
            ->exists();

        if (!$hasAccess) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        $location = VehicleTracking::where('vehicle_id', $vehicleId)
            ->latest('recorded_at')
            ->first(['latitude', 'longitude', 'speed', 'recorded_at']);

        if ($location) {
            return response()->json([
                'latitude' => (float)$location->latitude,
                'longitude' => (float)$location->longitude,
                'speed' => (float)$location->speed,
                'recorded_at' => $location->recorded_at->toDateTimeString(),
            ]);
        }

        return response()->json(['error' => 'Location not found'], 404);
    }
}
