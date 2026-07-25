<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Staff;

use App\Http\Controllers\Controller;
use App\Models\Vehicle;
use App\Models\TransportRoute;
use App\Models\StudentTransport;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class TransportDashboardController extends Controller
{
    /**
     * Get the transport dashboard metrics.
     */
    public function index(Request $request): JsonResponse
    {
        try {
            $user = $request->user();

            if (!$user || !$user->school_id) {
                return response()->json([
                    'success' => false,
                    'message' => 'User not associated with any school.',
                ], 403);
            }

            $schoolId = $user->school_id;

            $totalVehicles = Vehicle::where('school_id', $schoolId)->count();
            $activeRoutes = TransportRoute::where('school_id', $schoolId)->count();
            $studentsUsingTransport = StudentTransport::whereHas('route', function($q) use ($schoolId) {
                $q->where('school_id', $schoolId);
            })->count();
            $vehiclesOnDuty = Vehicle::where('school_id', $schoolId)->where('tracking_enabled', true)->count();

            // Get recent alerts mock data (since no table exists yet, matching web controller)
            $recentAlerts = [
                ['type' => 'danger', 'title' => 'Route 4 Delayed', 'desc' => 'Delayed by 10 mins due to traffic at Central Crossing.', 'time' => '15 MINS AGO'],
                ['type' => 'warning', 'title' => 'Route Diversion', 'desc' => 'Route 7 diverted via West End due to road construction.', 'time' => '1 HOUR AGO'],
                ['type' => 'success', 'title' => 'All Morning Routes Completed', 'desc' => '12 out of 12 active morning routes successfully completed drop-offs.', 'time' => '2 HOURS AGO'],
            ];

            // Vehicle Inventory List
            $inventoryVehicles = Vehicle::where('school_id', $schoolId)
                ->with('transportRoutes')
                ->latest()
                ->take(5)
                ->get()
                ->map(function ($vehicle) {
                    $routeNames = $vehicle->transportRoutes->pluck('name')->implode(', ');
                    return [
                        'id' => $vehicle->id,
                        'vehicle_number' => $vehicle->vehicle_number,
                        'driver_name' => $vehicle->driver_name,
                        'route_name' => $routeNames ?: 'Unassigned',
                        'capacity' => $vehicle->capacity,
                        'status' => 'IN SERVICE', // Mocked status matching web
                    ];
                });

            // Live Fleet Locations
            $liveLocations = Vehicle::where('school_id', $schoolId)
                ->where('tracking_enabled', true)
                ->with(['vehicleTrackings' => function($query) {
                    $query->latest('recorded_at')->take(1);
                }])
                ->get()
                ->map(function ($vehicle) {
                    $latest = $vehicle->vehicleTrackings->first();
                    if ($latest) {
                        return [
                            'id' => $vehicle->id,
                            'vehicle_number' => $vehicle->vehicle_number,
                            'latitude' => $latest->latitude,
                            'longitude' => $latest->longitude,
                        ];
                    }
                    return null;
                })
                ->filter()
                ->values();

            return response()->json([
                'success' => true,
                'data' => [
                    'totalVehicles' => $totalVehicles,
                    'activeRoutes' => $activeRoutes,
                    'studentsUsingTransport' => $studentsUsingTransport,
                    'vehiclesOnDuty' => $vehiclesOnDuty,
                    'recentAlerts' => $recentAlerts,
                    'inventoryVehicles' => $inventoryVehicles,
                    'liveLocations' => $liveLocations,
                ]
            ]);

        } catch (\Exception $e) {
            Log::error('Staff App Transport Dashboard Error: ' . $e->getMessage(), ['trace' => $e->getTraceAsString()]);
            return response()->json([
                'success' => false,
                'message' => 'Unable to load transport dashboard data.'
            ], 500);
        }
    }
}
