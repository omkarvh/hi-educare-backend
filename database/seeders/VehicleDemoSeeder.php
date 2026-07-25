<?php

namespace Database\Seeders;

use App\Models\RouteStop;
use App\Models\School;
use App\Models\Student;
use App\Models\TransportRoute;
use App\Models\Vehicle;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Demo transport fleet for the dashboard "Transport Status" widget.
 *
 * Seeds a small fleet per school — vehicles with varied live statuses
 * (On Trip / Idle / Offline), each with one route, a pickup stop, and a few
 * real students attached (via student_transports) so the widget shows student
 * counts. Everything reuses real students; all FKs are satisfied.
 *
 * Idempotent: demo vehicles are tagged by `note`; on re-run their routes,
 * stops and student assignments are cleared first, then rebuilt. school_id is
 * set explicitly (console has no authenticated user).
 *
 * Run (all schools):   php artisan db:seed --class=VehicleDemoSeeder
 * Target one school:   VEHICLE_DEMO_SCHOOL=1 php artisan db:seed --class=VehicleDemoSeeder
 */
class VehicleDemoSeeder extends Seeder
{
    /** Marker on `vehicles.note` so re-runs are self-cleaning. */
    private const NOTE = 'Seeded demo vehicle';

    /**
     * Fleet blueprint. Each row:
     * [number, model, capacity, driver, phone, tracking_enabled, is_trip_active, routeName, fare, studentCount].
     */
    private const FLEET = [
        ['CG04AB1234', 'Tata Starbus',       40, 'Ramesh Kumar',  '9826011001', true,  true,  'Route A — Shankar Nagar', 1200, 6],
        ['CG04CD5678', 'Ashok Leyland Lynx',  45, 'Suresh Yadav',  '9826011002', true,  false, 'Route B — Telibandha',    1100, 8],
        ['CG04EF9012', 'Force Traveller',     26, 'Mahesh Sahu',   '9826011003', false, false, 'Route C — Devendra Nagar', 900, 4],
        ['CG04GH3456', 'Tata Winger',         15, 'Dinesh Verma',  '9826011004', true,  true,  'Route D — Pandri',        1000, 5],
        ['CG04IJ7890', 'Eicher Skyline',      50, 'Rakesh Sharma', '9826011005', true,  false, 'Route E — Amanaka',       1300, 7],
        ['CG04KL2345', 'Mahindra Cruzio',     20, 'Vijay Nair',    '9826011006', false, false, 'Route F — Kota',           800, 3],
    ];

    /** Rough Raipur coordinates so stops carry plausible geo values. */
    private const BASE_LAT = 21.2514;
    private const BASE_LNG = 81.6296;

    public function run(): void
    {
        $only = env('VEHICLE_DEMO_SCHOOL');

        $schools = School::query()
            ->when($only, fn ($q) => $q->where('id', $only))
            ->get(['id', 'name']);

        if ($schools->isEmpty()) {
            $this->command?->error('VehicleDemoSeeder: no schools found'
                . ($only ? " for id #{$only}." : '.'));
            return;
        }

        $now = Carbon::now();
        $vehiclesTotal = 0;

        foreach ($schools as $school) {
            $this->cleanup($school->id);

            // A pool of real students NOT already on a route — student_transports
            // has a UNIQUE(student_id), so each student maps to exactly one route.
            $studentIds = Student::withoutGlobalScopes()
                ->where('school_id', $school->id)
                ->whereNotIn('id', DB::table('student_transports')->pluck('student_id'))
                ->orderBy('id')
                ->limit(60)
                ->pluck('id')
                ->all();
            $cursor = 0;

            foreach (self::FLEET as $j => [$number, $model, $capacity, $driver, $phone, $tracking, $active, $routeName, $fare, $count]) {
                $vehicle = Vehicle::create([
                    'school_id'        => $school->id,
                    'vehicle_number'   => $number,
                    'model'            => $model,
                    'capacity'         => $capacity,
                    'driver_name'      => $driver,
                    'driver_phone'     => $phone,
                    'tracking_enabled' => $tracking,
                    'is_trip_active'   => $active,
                    'note'             => self::NOTE,
                ]);
                $vehiclesTotal++;

                $route = TransportRoute::create([
                    'school_id'  => $school->id,
                    'vehicle_id' => $vehicle->id,
                    'name'       => $routeName,
                    'fare'       => $fare,
                ]);

                $stop = RouteStop::create([
                    'transport_route_id' => $route->id,
                    'name'               => 'Main Stop',
                    'latitude'           => self::BASE_LAT + ($j * 0.01),
                    'longitude'          => self::BASE_LNG + ($j * 0.01),
                    'stop_order'         => 1,
                    'fare'               => $fare,
                ]);

                // Attach a distinct slice of the student pool to this route
                // (no reuse — the UNIQUE(student_id) forbids it).
                $rows = [];
                for ($k = 0; $k < $count && $cursor < count($studentIds); $k++, $cursor++) {
                    $sid = $studentIds[$cursor];
                    $rows[] = [
                        'school_id'          => $school->id,
                        'student_id'         => $sid,
                        'transport_route_id' => $route->id,
                        'route_stop_id'      => $stop->id,
                        // status enum is a live-trip state (boarded/departed/absent);
                        // a plain route assignment leaves it null, matching real rows.
                        'status'             => null,
                        'created_at'         => $now,
                        'updated_at'         => $now,
                    ];
                }
                if ($rows) {
                    DB::table('student_transports')->insert($rows);
                }
            }
        }

        $this->command?->info("VehicleDemoSeeder: seeded {$vehiclesTotal} vehicles across {$schools->count()} school(s).");
    }

    /**
     * Remove this seeder's previous demo fleet for a school (routes, stops and
     * student assignments included) so re-running never duplicates.
     */
    private function cleanup(int $schoolId): void
    {
        $vehicleIds = Vehicle::withoutGlobalScopes()
            ->where('school_id', $schoolId)
            ->where('note', self::NOTE)
            ->pluck('id');

        if ($vehicleIds->isEmpty()) {
            return;
        }

        $routeIds = TransportRoute::withoutGlobalScopes()
            ->whereIn('vehicle_id', $vehicleIds)
            ->pluck('id');

        if ($routeIds->isNotEmpty()) {
            DB::table('student_transports')->whereIn('transport_route_id', $routeIds)->delete();
            RouteStop::whereIn('transport_route_id', $routeIds)->delete();
            TransportRoute::withoutGlobalScopes()->whereIn('id', $routeIds)->delete();
        }

        Vehicle::withoutGlobalScopes()->whereIn('id', $vehicleIds)->delete();
    }
}
