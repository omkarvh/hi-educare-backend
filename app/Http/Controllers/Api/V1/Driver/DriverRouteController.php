<?php

namespace App\Http\Controllers\Api\V1\Driver;

use App\Http\Controllers\Controller;
use App\Models\StudentTransport;
use App\Models\TransportRoute;
use App\Models\Vehicle;
use App\Services\Transport\TripService;
use Carbon\Carbon;
use Illuminate\Http\Request;

/**
 * "What am I driving today, and where does it stop?"
 *
 * The gap this fills: every stop the app knew about lived inside
 * `/trips/{id}/manifest`, which needs a trip that has already started. So a
 * driver could not look at their own route BEFORE pressing Start — which is
 * exactly when a new or relief driver needs it.
 *
 * Deliberately student-count only, never student names. This is browsable at
 * any hour with no trip open, and a screen that lists children by name outside
 * a running trip is a privacy surface we do not need. Names appear on the
 * manifest, gated on the trip and on `full` mode (plan §8).
 */
class DriverRouteController extends Controller
{
    public function __construct(protected TripService $trips)
    {
    }

    public function show(Request $request)
    {
        $driver = $request->user();

        $vehicle = $driver->vehicle_id
            ? Vehicle::withoutGlobalScopes()->find($driver->vehicle_id)
            : null;

        if (! $vehicle) {
            return response()->json([
                'status' => 'success',
                'data' => [
                    'route' => null,
                    'message' => 'No bus has been assigned to you yet. Please contact your school office.',
                ],
            ]);
        }

        // Prefer the run the driver is about to do (or is doing); fall back to
        // the vehicle's route when the bus has no timetable at all.
        $schedule = $this->trips->guessSchedule($vehicle, Carbon::now());
        $route = $schedule?->route;

        if (! $route) {
            $routes = TransportRoute::withoutGlobalScopes()
                ->where('vehicle_id', $vehicle->id)
                ->get();

            // Exactly one, or none. Picking arbitrarily from several would show
            // a driver the wrong village names with no way to tell.
            $route = $routes->count() === 1 ? $routes->first() : null;
        }

        if (! $route) {
            return response()->json([
                'status' => 'success',
                'data' => [
                    'route' => null,
                    'message' => 'No route is set up for this bus yet.',
                ],
            ]);
        }

        $route->loadMissing('stops');
        $stops = $route->stops->sortBy('stop_order')->values();

        // One grouped query rather than one per stop.
        $countsByStop = StudentTransport::withoutGlobalScopes()
            ->where('transport_route_id', $route->id)
            ->selectRaw('route_stop_id, COUNT(*) AS total')
            ->groupBy('route_stop_id')
            ->pluck('total', 'route_stop_id');

        $isDrop = ($schedule?->direction ?? 'pickup') === 'drop';

        return response()->json([
            'status' => 'success',
            'data' => [
                'route' => [
                    'id' => $route->id,
                    'name' => $route->name,
                    'vehicle_number' => $vehicle->vehicle_number,
                    'direction' => $schedule?->direction ?? 'pickup',
                    'label' => $schedule?->displayLabel(),
                    'start_time' => $schedule?->start_time
                        ? Carbon::parse($schedule->start_time)->format('H:i')
                        : null,
                    'stop_count' => $stops->count(),
                    'student_count' => (int) $countsByStop->sum(),
                    // Scheduled duration, not distance. The reference designs
                    // show "28.6 km" but `transport_routes` has no distance
                    // column, and a number invented on the client is worse
                    // than a field the driver simply does not see.
                    'duration_minutes' => ($schedule?->start_time && $schedule?->end_time)
                        ? Carbon::parse($schedule->start_time)
                            ->diffInMinutes(Carbon::parse($schedule->end_time))
                        : null,
                ],
                'stops' => $stops->map(fn ($stop) => [
                    'id' => $stop->id,
                    'name' => $stop->name,
                    'stop_order' => $stop->stop_order,
                    // Show the time for the direction actually being driven —
                    // a drop run listing pickup times is worse than no times.
                    'time' => $isDrop ? $stop->drop_time : $stop->pickup_time,
                    'student_count' => (int) ($countsByStop[$stop->id] ?? 0),
                ])->values(),
            ],
        ]);
    }
}
