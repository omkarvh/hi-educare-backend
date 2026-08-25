<?php

namespace App\Http\Controllers\School\Transport;

use App\Http\Controllers\Controller;
use App\Models\Vehicle;
use App\Models\VehicleTracking;
use App\Models\TransportRoute;
use App\Models\StopArrival;
use App\Models\ProximityAlert;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class TripTimelineController extends Controller
{
    /**
     * Show the timeline page with vehicle/date selector.
     */
    public function index(Request $request)
    {
        $vehicles = Vehicle::where('tracking_enabled', true)->get();
        $selectedVehicle = null;
        $selectedDate = $request->get('date', now()->toDateString());
        $trackingData = collect();
        $routeStops = collect();
        $stopArrivals = collect();
        $proximityAlerts = collect();

        if ($request->filled('vehicle_id')) {
            $selectedVehicle = Vehicle::where('id', $request->vehicle_id)
                ->where('school_id', auth()->user()->school_id)
                ->first();

            if ($selectedVehicle) {
                // Get all tracking points for that vehicle on that date
                $trackingData = VehicleTracking::where('vehicle_id', $selectedVehicle->id)
                    ->whereDate('recorded_at', $selectedDate)
                    ->orderBy('recorded_at', 'asc')
                    ->get();

                // Stops for ALL of the vehicle's routes. A bus that runs one route
                // in the morning and another in the afternoon used to plot only
                // the first route's stops against a full day of breadcrumbs.
                // The parent route is attached to each stop so the map can label
                // which route a marker belongs to (stop_order repeats per route).
                $routeStops = TransportRoute::where('vehicle_id', $selectedVehicle->id)
                    ->with('stops')
                    ->get()
                    ->flatMap(fn ($route) => $route->stops->each(
                        fn ($stop) => $stop->setRelation('route', $route)
                    ));

                // Get stop arrival/departure records for this vehicle on this date
                $stopArrivals = StopArrival::where('vehicle_id', $selectedVehicle->id)
                    ->where('trip_date', $selectedDate)
                    ->with('routeStop')
                    ->orderBy('arrived_at', 'asc')
                    ->get();

                // Get proximity alerts sent for this vehicle on this date
                $proximityAlerts = ProximityAlert::where('vehicle_id', $selectedVehicle->id)
                    ->where('trip_date', $selectedDate)
                    ->with(['routeStop', 'student'])
                    ->orderBy('notified_at', 'asc')
                    ->get();
            }
        }

        return view('school.transport.tracking.timeline', compact(
            'vehicles',
            'selectedVehicle',
            'selectedDate',
            'trackingData',
            'routeStops',
            'stopArrivals',
            'proximityAlerts'
        ));
    }

    /**
     * API endpoint: Get tracking data for a vehicle on a date (for AJAX reloads).
     */
    public function getData(Request $request)
    {
        $request->validate([
            'vehicle_id' => 'required|exists:vehicles,id',
            'date' => 'required|date',
        ]);

        try {
            $vehicle = Vehicle::where('id', $request->vehicle_id)
                ->where('school_id', auth()->user()->school_id)
                ->firstOrFail();

            $trackingData = VehicleTracking::where('vehicle_id', $vehicle->id)
                ->whereDate('recorded_at', $request->date)
                ->orderBy('recorded_at', 'asc')
                ->get(['latitude', 'longitude', 'speed', 'recorded_at']);

            // Stops across ALL of the vehicle's routes (see index()).
            $routeStops = TransportRoute::where('vehicle_id', $vehicle->id)
                ->with('stops')
                ->get()
                ->flatMap(fn ($route) => $route->stops->map(fn ($stop) => [
                    'name' => $stop->name,
                    'latitude' => $stop->latitude,
                    'longitude' => $stop->longitude,
                    'stop_order' => $stop->stop_order,
                    'route_name' => $route->name,
                ]))
                ->values();

            // Calculate trip summary
            $summary = null;
            if ($trackingData->count() > 0) {
                $first = $trackingData->first();
                $last = $trackingData->last();
                $maxSpeed = $trackingData->max('speed');
                $avgSpeed = round($trackingData->avg('speed'), 1);
                $durationMinutes = $first->recorded_at->diffInMinutes($last->recorded_at);

                // Calculate total distance (Haversine)
                $totalDistance = 0;
                for ($i = 1; $i < $trackingData->count(); $i++) {
                    $totalDistance += $this->haversine(
                        $trackingData[$i - 1]->latitude,
                        $trackingData[$i - 1]->longitude,
                        $trackingData[$i]->latitude,
                        $trackingData[$i]->longitude
                    );
                }

                $summary = [
                    'total_points' => $trackingData->count(),
                    'start_time' => $first->recorded_at->format('h:i A'),
                    'end_time' => $last->recorded_at->format('h:i A'),
                    'duration' => $durationMinutes . ' min',
                    'total_distance_km' => round($totalDistance, 2),
                    'max_speed' => round($maxSpeed, 1),
                    'avg_speed' => $avgSpeed,
                ];
            }

            return response()->json([
                'tracking' => $trackingData,
                'stops' => $routeStops,
                'summary' => $summary,
            ]);
        } catch (\Exception $e) {
            Log::error('Timeline Data Error: ' . $e->getMessage());
            return response()->json(['error' => 'Failed to load data'], 500);
        }
    }

    /**
     * Calculate distance between two coordinates using Haversine formula (in km).
     */
    private function haversine($lat1, $lon1, $lat2, $lon2)
    {
        $earthRadius = 6371; // km
        $dLat = deg2rad($lat2 - $lat1);
        $dLon = deg2rad($lon2 - $lon1);
        $a = sin($dLat / 2) * sin($dLat / 2) +
            cos(deg2rad($lat1)) * cos(deg2rad($lat2)) *
            sin($dLon / 2) * sin($dLon / 2);
        $c = 2 * atan2(sqrt($a), sqrt(1 - $a));
        return $earthRadius * $c;
    }
}
