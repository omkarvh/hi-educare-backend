<?php

namespace App\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use App\Models\Vehicle;
use App\Models\VehicleTracking;
use App\Models\StopArrival;
use App\Models\ProximityAlert;
use App\Models\StudentTransport;
use App\Models\TransportRoute;
use App\Models\School;
use App\Models\VehicleTrip;
use App\Jobs\SendProximityAlert;
use Illuminate\Support\Facades\Log;

class ProcessGpsPing implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    protected $data;

    /**
     * Create a new job instance.
     * $data should contain: 
     * - 'vehicle_id' OR 'imei'
     * - 'lat' (latitude)
     * - 'lng' (longitude)
     * - 'speed' (optional, default 0)
     */
    public function __construct(array $data)
    {
        $this->data = $data;
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        try {
            // 1. Find the Vehicle
            $vehicle = null;
            if (isset($this->data['vehicle_id'])) {
                $vehicle = Vehicle::withoutGlobalScopes()->find($this->data['vehicle_id']);
            } elseif (isset($this->data['imei'])) {
                $vehicle = Vehicle::withoutGlobalScopes()->where('gps_device_imei', $this->data['imei'])->first();
            }

            if (!$vehicle) {
                return;
            }

            // 2. Bind this ping to the bus's open trip, so breadcrumbs group per
            //    run (map replay, distance, punctuality). Null for a hardware
            //    tracker with no trip open — the ping is still recorded.
            $trip = VehicleTrip::withoutGlobalScopes()
                ->where('vehicle_id', $vehicle->id)
                ->where('status', VehicleTrip::STATUS_IN_PROGRESS)
                ->latest('started_at')
                ->first();

            // 3. Save Location Data.
            //    recorded_at comes from the DEVICE when supplied: a batch
            //    flushed after an offline stretch must reconstruct the real
            //    trail, not collapse every queued ping onto the moment the
            //    phone regained signal.
            //
            //    It MUST be converted into the app timezone before it is
            //    stored. The driver app sends ISO-8601 in UTC (`...Z`), and
            //    Carbon::parse keeps that instant in UTC — Eloquent then writes
            //    the UTC wall-clock into a column every other writer fills with
            //    `now()`, i.e. local time. On an Asia/Kolkata deployment that
            //    filed every ping 5h30m in the past, which silently:
            //      - put pings on the PREVIOUS DATE, so the Trip Timeline's
            //        whereDate() found nothing for a run that had just happened;
            //      - made Live Ops compute a ping age of 330+ minutes, flagging
            //        every healthy bus as silent;
            //      - showed parents a stale "last seen" time.
            //    A naive string with no offset still parses as app-timezone, so
            //    hardware trackers that post local time are unaffected.
            VehicleTracking::create([
                'vehicle_id' => $vehicle->id,
                'vehicle_trip_id' => $trip?->id,
                'latitude' => $this->data['lat'],
                'longitude' => $this->data['lng'],
                'speed' => $this->data['speed'] ?? 0,
                'recorded_at' => !empty($this->data['recorded_at'])
                    ? \Carbon\Carbon::parse($this->data['recorded_at'])
                        ->setTimezone(config('app.timezone'))
                    : now(),
            ]);

            // 4. Detect Stop Arrivals/Departures
            $this->detectStopEvents($vehicle, (float)$this->data['lat'], (float)$this->data['lng'], $trip);
        } catch (\Exception $e) {
            Log::error('ProcessGpsPing Error: ' . $e->getMessage());
        }
    }

    /**
     * Detect if the bus has arrived at or departed from any route stop.
     *
     * A vehicle may serve MORE THAN ONE route (e.g. Route A on the morning
     * pickup, Route B on the afternoon drop). This used to take ->first() only,
     * so every stop on every other route of the same bus was invisible: no
     * arrival was recorded and no parent on those stops was ever alerted.
     * We now geofence against the stops of ALL of the vehicle's routes.
     */
    private function detectStopEvents(Vehicle $vehicle, float $lat, float $lng, ?VehicleTrip $trip = null): void
    {
        try {
            // Always geofence against EVERY route on the vehicle, even when the
            // open trip names one.
            //
            // Narrowing to the trip's route looks tidier but fails badly: the
            // route is often inferred rather than chosen (§2.1 — simple mode has
            // no picker), so a wrong guess would silently stop detecting
            // arrivals AND stop the proximity alerts parents actually rely on.
            // A spurious arrival for a stop the bus merely drove past is a far
            // cheaper error than a parent never being told the bus is coming.
            $routes = TransportRoute::withoutGlobalScopes()
                ->where('vehicle_id', $vehicle->id)
                ->with('stops')
                ->get();

            if ($routes->isEmpty()) return;

            // Stops are owned by exactly one route (route_stops.transport_route_id),
            // so ids stay unique across the merge — no de-duplication needed.
            $stops = $routes->flatMap->stops;
            if ($stops->isEmpty()) return;

            $today = now()->toDateString();
            $arrivalRadius = 0.2; // 200 meters

            $school = School::find($vehicle->school_id);
            $proximityRadius = $school->proximity_alert_distance_km ?? 2.0;

            $stopIds = $stops->pluck('id')->toArray();

            $existingArrivals = StopArrival::where('vehicle_id', $vehicle->id)
                ->where('trip_date', $today)
                ->whereIn('route_stop_id', $stopIds)
                ->get()
                ->keyBy('route_stop_id');

            // withoutGlobalScopes() because a sync-queue dispatch runs inside the
            // caller's request, where an authenticated user would otherwise narrow
            // this to their own school.
            $studentTransports = StudentTransport::withoutGlobalScopes()
                ->whereIn('transport_route_id', $routes->pluck('id')->toArray())
                ->whereIn('route_stop_id', $stopIds)
                ->get()
                ->groupBy('route_stop_id');

            $existingAlerts = ProximityAlert::where('vehicle_id', $vehicle->id)
                ->where('trip_date', $today)
                ->whereIn('route_stop_id', $stopIds)
                ->get()
                ->groupBy(function ($alert) {
                    return $alert->route_stop_id . '_' . $alert->student_id;
                });

            foreach ($stops as $stop) {
                $distance = $this->haversine($lat, $lng, (float)$stop->latitude, (float)$stop->longitude);

                // Arrival Detection
                $arrival = $existingArrivals->get($stop->id);
                if ($distance <= $arrivalRadius) {
                    if (!$arrival) {
                        StopArrival::create([
                            'vehicle_id' => $vehicle->id,
                            'vehicle_trip_id' => $trip?->id,
                            'route_stop_id' => $stop->id,
                            'trip_date' => $today,
                            'source' => 'auto_geofence',
                            'arrival_lat' => $lat,
                            'arrival_lng' => $lng,
                            'arrived_at' => now(),
                        ]);
                    }
                } else {
                    if ($arrival && $arrival->departed_at === null && $arrival->arrived_at->diffInSeconds(now()) > 10) {
                        $arrival->update(['departed_at' => now()]);
                    }
                }

                // Proximity Alerts
                if ($distance <= $proximityRadius) {
                    $stopStudents = $studentTransports->get($stop->id, collect());
                    foreach ($stopStudents as $st) {
                        $alertKey = $stop->id . '_' . $st->student_id;
                        if (!$existingAlerts->has($alertKey)) {
                            $alert = ProximityAlert::create([
                                'vehicle_id' => $vehicle->id,
                                'route_stop_id' => $stop->id,
                                'student_id' => $st->student_id,
                                'trip_date' => $today,
                                'distance_km' => round($distance, 2),
                                'notified_at' => now(),
                            ]);
                            SendProximityAlert::dispatch($alert->id);
                        }
                    }
                }
            }
        } catch (\Exception $e) {
            Log::warning('Stop Detection Error: ' . $e->getMessage());
        }
    }

    private function haversine(float $lat1, float $lon1, float $lat2, float $lon2): float
    {
        $earthRadius = 6371;
        $dLat = deg2rad($lat2 - $lat1);
        $dLon = deg2rad($lon2 - $lon1);
        $a = sin($dLat / 2) ** 2 + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLon / 2) ** 2;
        return $earthRadius * 2 * atan2(sqrt($a), sqrt(1 - $a));
    }
}
