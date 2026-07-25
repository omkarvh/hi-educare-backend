<?php

namespace App\Http\Controllers\School\Transport;

use App\Http\Controllers\Controller;
use App\Models\Vehicle;
use App\Models\VehicleTracking;
use Illuminate\Support\Facades\Log;

class VehicleMapController extends Controller
{
    /**
     * Display a list of all vehicles that can be tracked.
     */
    public function index()
    {
        $vehicles = Vehicle::where('tracking_enabled', true)->get();
        return view('school.transport.tracking.index', compact('vehicles'));
    }

    /**
     * Show the live tracking map for a specific vehicle.
     */
    public function show(Vehicle $vehicle)
    {
        if ($vehicle->school_id !== auth()->user()->school_id) {
            abort(404);
        }

        try {
            $latestLocation = $vehicle->vehicleTrackings()->latest('recorded_at')->first();
            return view('school.transport.tracking.show', compact('vehicle', 'latestLocation'));
        } catch (\Exception $e) {
            Log::error('Tracking Show Error: ' . $e->getMessage());
            return back()->with('error', 'Failed to load tracking data.');
        }
    }

    /**
     * API endpoint for fetching the latest vehicle location via AJAX.
     */
    public function getLatestLocation($vehicleId)
    {
        try {
            $vehicle = Vehicle::where('id', $vehicleId)
                              ->where('school_id', auth()->user()->school_id)
                              ->firstOrFail();

            $location = $vehicle->vehicleTrackings()->latest('recorded_at')->first(['latitude', 'longitude', 'speed']);

            if ($location) {
                return response()->json($location);
            }
            return response()->json(['error' => 'Location not found'], 404);
        } catch (\Exception $e) {
            Log::error('Get Latest Location Error: ' . $e->getMessage());
            return response()->json(['error' => 'Failed to fetch location'], 500);
        }
    }
}