<?php

namespace App\Http\Controllers\Parent;

use App\Http\Controllers\Controller;
use App\Models\Student;
use App\Models\StudentTransport;
use App\Models\VehicleTracking;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Session;

class TransportController extends Controller
{
    /**
     * Display the transport tracking page for the currently active student.
     */
    public function index()
    {
        $studentId = Session::get('active_student_id');
        $student = Student::with([
            'transportAssignment.route.vehicle',
            'transportAssignment.route.stops',
            'transportAssignment.stop'
        ])->findOrFail($studentId);

        // Check if the student is assigned to any transport
        if (!$student->transportAssignment || !$student->transportAssignment->route || !$student->transportAssignment->route->vehicle) {
            return view('parent.transport.not_assigned');
        }

        $vehicle = $student->transportAssignment->route->vehicle;
        $transportRoute = $student->transportAssignment->route;
        $studentAssignedStop = $student->transportAssignment->stop;

        // Get the latest known location of the vehicle
        $latestLocation = VehicleTracking::where('vehicle_id', $vehicle->id)
                                          ->latest('recorded_at')
                                          ->first();

        // Prepare route stops data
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

        return view('parent.transport.index', compact(
            'student', 
            'vehicle', 
            'latestLocation',
            'transportRoute',
            'routeStops',
            'studentAssignedStop'
        ));
    }

    /**
     * API endpoint for fetching the latest vehicle location via AJAX.
     */
    public function getLatestLocation($vehicleId)
    {
        // Basic security check could be added here if needed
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