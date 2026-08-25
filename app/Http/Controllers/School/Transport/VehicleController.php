<?php

namespace App\Http\Controllers\School\Transport;

use App\Http\Controllers\Controller;
use App\Models\Vehicle;
use App\Models\TransportRoute;
use App\Models\StudentTransport;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Log;

class VehicleController extends Controller
{
    public function dashboard()
    {
        $schoolId = auth()->user()->school_id;

        $totalVehicles = Vehicle::where('school_id', $schoolId)->count();
        $activeRoutes = TransportRoute::where('school_id', $schoolId)->count();
        $studentsUsingTransport = StudentTransport::whereHas('route', function($q) use ($schoolId) {
            $q->where('school_id', $schoolId);
        })->count();
        $vehiclesOnDuty = Vehicle::where('school_id', $schoolId)->where('tracking_enabled', true)->count();

        // Get recent alerts mock data (since no table exists yet)
        $recentAlerts = [
            (object)['type' => 'danger', 'title' => 'Route 4 Delayed', 'desc' => 'Delayed by 10 mins due to traffic at Central Crossing.', 'time' => '15 MINS AGO'],
            (object)['type' => 'warning', 'title' => 'Route Diversion', 'desc' => 'Route 7 diverted via West End due to road construction.', 'time' => '1 HOUR AGO'],
            (object)['type' => 'success', 'title' => 'All Morning Routes Completed', 'desc' => '12 out of 12 active morning routes successfully completed drop-offs.', 'time' => '2 HOURS AGO'],
        ];

        // Vehicle Inventory List for middle panel
        $inventoryVehicles = Vehicle::where('school_id', $schoolId)->with('transportRoutes')->take(5)->get();

        return view('school.transport.dashboard', compact(
            'totalVehicles', 
            'activeRoutes', 
            'studentsUsingTransport', 
            'vehiclesOnDuty',
            'recentAlerts',
            'inventoryVehicles'
        ));
    }

    public function getFleetLocations()
    {
        try {
            $schoolId = auth()->user()->school_id;
            $vehicles = Vehicle::where('school_id', $schoolId)
                               ->where('tracking_enabled', true)
                               ->with(['vehicleTrackings' => function($query) {
                                   $query->latest('recorded_at')->take(1);
                               }])
                               ->get();

            $fleetLocations = [];
            foreach ($vehicles as $vehicle) {
                $latest = $vehicle->vehicleTrackings->first();
                if ($latest) {
                    $fleetLocations[] = [
                        'id' => $vehicle->id,
                        'vehicle_number' => $vehicle->vehicle_number,
                        'driver_name' => $vehicle->driver_name,
                        'driver_phone' => $vehicle->driver_phone,
                        'latitude' => $latest->latitude,
                        'longitude' => $latest->longitude,
                        'speed' => $latest->speed,
                    ];
                }
            }

            return response()->json($fleetLocations);
        } catch (\Exception $e) {
            Log::error('Get Fleet Locations Error: ' . $e->getMessage());
            return response()->json(['error' => 'Failed to fetch fleet locations'], 500);
        }
    }

    public function index()
    {
        $vehicles = Vehicle::latest()->get();
        return view('school.transport.vehicles.index', compact('vehicles'));
    }

    public function create()
    {
        return view('school.transport.vehicles.create');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'vehicle_number' => 'required|string|max:255',
            'model' => 'nullable|string|max:255',
            'capacity' => 'nullable|integer|min:0',
            'driver_name' => 'nullable|string|max:255',
            'driver_phone' => 'nullable|string|max:255',
            'driver_password' => 'nullable|string|min:6', 
            'gps_device_imei' => 'nullable|string|max:255|unique:vehicles,gps_device_imei',
            'api_token' => 'nullable|string',
            'note' => 'nullable|string',
        ]);

        try {
            $validated['tracking_enabled'] = $request->has('tracking_enabled');
            Vehicle::create($validated);

            return redirect()->route('school.transport.vehicles.index')->with('success', 'Vehicle added successfully.');
        } catch (\Exception $e) {
            Log::error('Vehicle Store Error: ' . $e->getMessage());
            return back()->withInput()->with('error', 'Failed to add vehicle: ' . $e->getMessage());
        }
    }

    public function show(Vehicle $vehicle)
    {
        // The route has always existed; the view did not, so this 500'd on
        // every visit. It is now the bus's detail page and the home of its
        // documents (plan §4.7).
        $vehicle->load(['documents' => fn ($q) => $q->orderByRaw('expires_on IS NULL')->orderBy('expires_on')]);

        return view('school.transport.vehicles.show', compact('vehicle'));
    }

    public function edit(Vehicle $vehicle)
    {
        return view('school.transport.vehicles.edit', compact('vehicle'));
    }

    public function update(Request $request, Vehicle $vehicle)
    {
        $validated = $request->validate([
            'vehicle_number' => 'required|string|max:255',
            'model' => 'nullable|string|max:255',
            'capacity' => 'nullable|integer|min:0',
            'driver_name' => 'nullable|string|max:255',
            'driver_phone' => 'nullable|string|max:255',
            'driver_password' => 'nullable|string|min:6',
            'gps_device_imei' => 'nullable|string|max:255|unique:vehicles,gps_device_imei,' . $vehicle->id,
            'api_token' => 'nullable|string',
            'note' => 'nullable|string',
        ]);

        try {
            $validated['tracking_enabled'] = $request->has('tracking_enabled');

            // Only update password if the admin typed a new one
            if (empty($validated['driver_password'])) {
                unset($validated['driver_password']);
            }

            $vehicle->update($validated);

            return redirect()->route('school.transport.vehicles.index')->with('success', 'Vehicle updated successfully.');
        } catch (\Exception $e) {
            Log::error('Vehicle Update Error: ' . $e->getMessage());
            return back()->withInput()->with('error', 'Failed to update vehicle. Please try again.');
        }
    }

    public function destroy(Vehicle $vehicle)
    {
        // Prevent deleting a vehicle that has active routes assigned
        if ($vehicle->transportRoutes()->count() > 0) {
            return back()->with('error', 'Cannot delete this vehicle. It is assigned to one or more transport routes. Please unassign it first.');
        }

        try {
            $vehicle->delete();
            return redirect()->route('school.transport.vehicles.index')->with('success', 'Vehicle deleted successfully.');
        } catch (\Exception $e) {
            Log::error('Vehicle Delete Error: ' . $e->getMessage());
            return back()->with('error', 'Failed to delete vehicle. Please try again.');
        }
    }

    public function generateApiToken()
    {
        try {
            $token = Str::random(60);
            return response()->json(['api_token' => $token]);
        } catch (\Exception $e) {
            Log::error('Token Generation Error: ' . $e->getMessage());
            return response()->json(['error' => 'Failed to generate token'], 500);
        }
    }

    /**
     * In-app "Module Guide" — explains the full transport workflow for staff.
     */
    public function guide()
    {
        return view('school.transport.guide');
    }
}