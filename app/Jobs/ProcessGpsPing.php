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

            // 2. Save Location Data
            VehicleTracking::create([
                'vehicle_id' => $vehicle->id,
                'latitude' => $this->data['lat'],
                'longitude' => $this->data['lng'],
                'speed' => $this->data['speed'] ?? 0,
                'recorded_at' => now(),
            ]);

            // 3. Detect Stop Arrivals/Departures
            $this->detectStopEvents($vehicle, (float)$this->data['lat'], (float)$this->data['lng']);
        } catch (\Exception $e) {
            Log::error('ProcessGpsPing Error: ' . $e->getMessage());
        }
    }

    /**
     * Detect if the bus has arrived at or departed from any route stop.
     */
    private function detectStopEvents(Vehicle $vehicle, float $lat, float $lng): void
    {
        try {
            $route = TransportRoute::withoutGlobalScopes()
                ->where('vehicle_id', $vehicle->id)
                ->first();

            if (!$route) return;

            $stops = $route->stops;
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

            $studentTransports = StudentTransport::where('transport_route_id', $route->id)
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
                            'route_stop_id' => $stop->id,
                            'trip_date' => $today,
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
