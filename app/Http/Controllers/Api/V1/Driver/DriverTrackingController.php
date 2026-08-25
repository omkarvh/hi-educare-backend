<?php

namespace App\Http\Controllers\Api\V1\Driver;

use App\Http\Controllers\Controller;
use App\Models\Vehicle;
use App\Models\VehicleTracking;
use App\Models\StopArrival;
use App\Models\ProximityAlert;
use App\Models\StudentTransport;
use App\Models\TransportRoute;
use App\Models\VehicleTrip;
use App\Jobs\SendProximityAlert;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

class DriverTrackingController extends Controller
{
    /**
     * Today's runs for the signed-in driver.
     *
     * This is the list the app's home screen is built from. In `simple` mode it
     * is not shown at all — the app auto-selects and renders one Start button —
     * but the same data drives both, so the school's records are identical
     * either way (§2.1).
     */
    public function today(Request $request)
    {
        $driver = $request->user();
        $vehicle = $driver->vehicle_id
            ? Vehicle::withoutGlobalScopes()->find($driver->vehicle_id)
            : null;

        if (!$vehicle) {
            return response()->json([
                'status' => 'success',
                'data' => [
                    'date' => now()->toDateString(),
                    'vehicle' => null,
                    'runs' => [],
                    'active_trip' => null,
                    'message' => 'No bus has been assigned to you yet. Please contact your school office.',
                ],
            ]);
        }

        $trips = app(\App\Services\Transport\TripService::class);
        $today = now();

        $schedules = $trips->schedulesForVehicle($vehicle, $today);

        // One query for the day's trips rather than one per schedule.
        $todaysTrips = VehicleTrip::withoutGlobalScopes()
            ->where('vehicle_id', $vehicle->id)
            ->whereDate('trip_date', $today->toDateString())
            ->get()
            ->keyBy('transport_route_schedule_id');

        $runs = $schedules->map(function ($schedule) use ($todaysTrips) {
            $trip = $todaysTrips->get($schedule->id);

            return [
                'schedule_id' => $schedule->id,
                'label' => $schedule->displayLabel(),
                'direction' => $schedule->direction,
                'route_id' => $schedule->transport_route_id,
                'route_name' => $schedule->route?->name,
                'planned_start_time' => $schedule->start_time,
                'planned_end_time' => $schedule->end_time,
                'trip_status' => $trip?->status,
                'trip_id' => $trip?->id,
                'started_at' => $trip?->started_at?->toIso8601String(),
                'ended_at' => $trip?->ended_at?->toIso8601String(),
            ];
        })->values();

        $active = $trips->openTrip($vehicle);

        return response()->json([
            'status' => 'success',
            'data' => [
                'date' => $today->toDateString(),
                'vehicle' => [
                    'id' => $vehicle->id,
                    'vehicle_number' => $vehicle->vehicle_number,
                    'tracking_enabled' => (bool) $vehicle->tracking_enabled,
                ],
                'runs' => $runs,
                'active_trip' => $active ? $this->tripPayload($active) : null,
            ],
        ]);
    }

    /**
     * Flush a batch of queued GPS pings.
     *
     * The app buffers pings locally (every ~10s while moving) and posts them in
     * one request, which is the difference between a bus that tracks all day on
     * one charge and one that dies at 11am. It is also how an offline stretch
     * catches up: each ping carries its OWN recorded time, so a tunnel produces
     * a correct trail rather than a straight line drawn on reconnect.
     */
    public function updateLocationBatch(Request $request)
    {
        try {
            $validated = $request->validate([
                'api_token' => 'nullable|string',
                'pings' => 'required|array|min:1|max:200',
                'pings.*.lat' => 'required|numeric',
                'pings.*.lng' => 'required|numeric',
                'pings.*.speed' => 'nullable|numeric',
                'pings.*.recorded_at' => 'nullable|date',
            ]);

            $vehicle = $this->resolveVehicle($request);

            if (!$vehicle instanceof Vehicle) {
                return $vehicle;
            }

            if (!$vehicle->is_trip_active) {
                // 200, not an error: the app must be able to drain its queue
                // after a trip ended without the flush failing forever.
                return response()->json([
                    'status' => 'ignored',
                    'message' => 'Trip is not active',
                    'accepted' => 0,
                ], 200);
            }

            foreach ($validated['pings'] as $ping) {
                \App\Jobs\ProcessGpsPing::dispatch([
                    'vehicle_id' => $vehicle->id,
                    'lat' => $ping['lat'],
                    'lng' => $ping['lng'],
                    'speed' => $ping['speed'] ?? 0,
                    'recorded_at' => $ping['recorded_at'] ?? null,
                ]);
            }

            return response()->json([
                'status' => 'success',
                'accepted' => count($validated['pings']),
            ]);
        } catch (ValidationException $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Invalid location data.',
                'errors' => $e->errors(),
            ], 422);
        } catch (\Exception $e) {
            Log::error('Batch Location Error: ' . $e->getMessage());

            return response()->json([
                'status' => 'error',
                'message' => 'Failed to process locations.',
            ], 500);
        }
    }

    protected function tripPayload(VehicleTrip $trip): array
    {
        return [
            'id' => $trip->id,
            'status' => $trip->status,
            'direction' => $trip->direction,
            'route_name' => $trip->route?->name,
            'schedule_id' => $trip->transport_route_schedule_id,
            // The run's OWN date, which is not always today (a 23:50 run started
            // at 00:05 belongs to the previous day). The app keys its §7 alarm
            // and decline records off this, and they must agree with the
            // adherence scan's dedupe key or a driver gets chased for a run
            // they are already driving.
            'trip_date' => $trip->trip_date instanceof \Carbon\CarbonInterface
                ? $trip->trip_date->toDateString()
                : $trip->trip_date,
            'started_at' => $trip->started_at?->toIso8601String(),
            'ended_at' => $trip->ended_at?->toIso8601String(),
            'delay_minutes' => $trip->delay_minutes,
            'distance_km' => $trip->distance_km !== null ? (float) $trip->distance_km : null,
            // Denormalised counters, so the home screen can show on-board /
            // absent / total without fetching the whole manifest.
            'student_total' => $trip->student_total,
            'student_picked' => $trip->student_picked,
            'student_absent' => $trip->student_absent,
        ];
    }

    /**
     * Work out which bus this ping belongs to.
     *
     * Two identities are accepted during the transition to driver accounts:
     *
     *  1. A Sanctum driver token (new). The vehicle comes from the driver's
     *     assignment, so no permanent shared secret travels with the ping.
     *  2. vehicles.api_token in the body (legacy app builds AND hardware GPS
     *     trackers, which have no other way to identify themselves).
     *
     * Returns a Vehicle, or a JsonResponse describing why it could not.
     */
    protected function resolveVehicle(Request $request)
    {
        // Explicitly the sanctum guard: these routes are NOT behind auth:sanctum
        // (hardware trackers must still reach them with only a body token), so
        // the default guard would resolve nothing. Returns null when no bearer
        // token is present, which falls through to the legacy path below.
        $driver = $request->user('sanctum');

        if ($driver instanceof \App\Models\TransportDriver) {
            if (!$driver->canSignIn()) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'This driver account is no longer active.',
                ], 403);
            }

            $vehicle = $driver->vehicle_id
                ? Vehicle::withoutGlobalScopes()->find($driver->vehicle_id)
                : null;

            if (!$vehicle) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'No bus has been assigned to you yet. Please contact your school office.',
                ], 409);
            }

            return $vehicle;
        }

        $token = (string) $request->input('api_token', '');

        if ($token === '') {
            return response()->json(['status' => 'error', 'message' => 'Invalid Token'], 401);
        }

        $vehicle = Vehicle::withoutGlobalScopes()->where('api_token', $token)->first();

        if (!$vehicle) {
            return response()->json(['status' => 'error', 'message' => 'Invalid Token'], 401);
        }

        return $vehicle;
    }

    /**
     * Start or Stop a trip.
     *
     * Accepts either identity (see resolveVehicle()):
     *   NEW      Authorization: Bearer <driver sanctum token>, { status }
     *   LEGACY   { api_token, status }
     */
    public function toggleTrip(Request $request)
    {
        try {
            $request->validate([
                'api_token' => 'nullable|string',
                'status' => 'required|in:start,stop',
                'schedule_id' => 'nullable|integer',
                'lat' => 'nullable|numeric',
                'lng' => 'nullable|numeric',
                'odometer' => 'nullable|integer|min:0',
            ]);

            $vehicle = $this->resolveVehicle($request);

            if (!$vehicle instanceof Vehicle) {
                return $vehicle; // an error JsonResponse
            }

            $driver = $request->user('sanctum');
            $driver = $driver instanceof \App\Models\TransportDriver ? $driver : null;
            $trips = app(\App\Services\Transport\TripService::class);

            if ($request->status === 'start') {
                // The driver pressed one button; the route is inferred (§2.1 —
                // no picker unless there is real ambiguity). An explicit
                // schedule_id from a richer app screen always wins.
                $schedule = null;
                if ($request->filled('schedule_id')) {
                    $schedule = \App\Models\TransportRouteSchedule::withoutGlobalScopes()
                        ->where('school_id', $vehicle->school_id)
                        ->find($request->input('schedule_id'));
                }

                $trip = $trips->start($vehicle, $driver, $schedule, [
                    'lat' => $request->input('lat'),
                    'lng' => $request->input('lng'),
                    'odometer' => $request->input('odometer'),
                ]);
            } else {
                $trip = $trips->openTrip($vehicle);

                if ($trip) {
                    $trips->end($trip, [
                        'lat' => $request->input('lat'),
                        'lng' => $request->input('lng'),
                        'odometer' => $request->input('odometer'),
                    ]);
                } else {
                    // No open trip (e.g. a hardware tracker, or a trip already
                    // auto-closed overnight). Keep the flag honest anyway.
                    $vehicle->forceFill(['is_trip_active' => false])->save();
                }
            }

            $vehicle->refresh();

            return response()->json([
                'status' => 'success',
                'message' => 'Trip ' . ($request->status === 'start' ? 'started' : 'stopped'),
                'is_trip_active' => $vehicle->is_trip_active,
                'trip' => $trip ? $this->tripPayload($trip) : null,
            ]);
        } catch (ValidationException $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Invalid request data.',
                'errors' => $e->errors()
            ], 422);
        } catch (\Exception $e) {
            Log::error('Toggle Trip Error: ' . $e->getMessage());
            return response()->json([
                'status' => 'error',
                'message' => 'An unexpected error occurred.'
            ], 500);
        }
    }

    /**
     * Update Location.
     * App hits this endpoint every X seconds in the background.
     */
    public function updateLocation(Request $request)
    {
        try {
            $validated = $request->validate([
                'api_token' => 'nullable|string',
                'lat' => 'required|numeric',
                'lng' => 'required|numeric',
                'speed' => 'nullable|numeric',
            ]);

            // 1. Resolve the bus from either identity
            $vehicle = $this->resolveVehicle($request);

            if (!$vehicle instanceof Vehicle) {
                return $vehicle; // an error JsonResponse
            }

            // 2. Check if the trip is actually active
            if (!$vehicle->is_trip_active) {
                return response()->json(['status' => 'ignored', 'message' => 'Trip is not active'], 200);
            }

            // 3. Dispatch Job (Scalable background processing)
            \App\Jobs\ProcessGpsPing::dispatch([
                'vehicle_id' => $vehicle->id,
                'lat' => $validated['lat'],
                'lng' => $validated['lng'],
                'speed' => $validated['speed'] ?? 0,
            ]);

            return response()->json(['status' => 'success']);
        } catch (ValidationException $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Invalid location data.',
                'errors' => $e->errors()
            ], 422);
        } catch (\Exception $e) {
            Log::error('Update Location Error: ' . $e->getMessage());
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to process location.'
            ], 500);
        }
    }
}
