<?php

namespace App\Http\Controllers\Api\V1\Driver;

use App\Http\Controllers\Controller;
use App\Models\VehicleTrip;
use Carbon\Carbon;
use Illuminate\Http\Request;

/**
 * The driver's own duty record (plan §5, "Today & trips").
 *
 * Scoped to the signed-in driver, never to a vehicle: a relief driver who took
 * one run on someone else's bus should see that run and nothing else on that
 * bus, and the driver who normally has it should not see the relief driver's.
 * `vehicle_trips.transport_driver_id` records who actually drove, which is what
 * makes that possible.
 *
 * This is also the read side of the punctuality data (§7 Layer 7): a driver who
 * can see their own on-time record is a driver who can argue with it, which is
 * the point of keeping it.
 */
class DriverTripHistoryController extends Controller
{
    /** Never let a bad `from` pull the whole table. */
    private const MAX_RANGE_DAYS = 92;

    public function index(Request $request)
    {
        $driver = $request->user();

        $data = $request->validate([
            'from' => 'nullable|date',
            'to' => 'nullable|date',
            'per_page' => 'nullable|integer|min:1|max:50',
        ]);

        $to = isset($data['to']) ? Carbon::parse($data['to']) : Carbon::now();
        $from = isset($data['from'])
            ? Carbon::parse($data['from'])
            : $to->copy()->subDays(29);

        if ($from->greaterThan($to)) {
            [$from, $to] = [$to, $from];
        }

        if ($from->diffInDays($to) > self::MAX_RANGE_DAYS) {
            $from = $to->copy()->subDays(self::MAX_RANGE_DAYS);
        }

        $query = VehicleTrip::withoutGlobalScopes()
            ->where('school_id', $driver->school_id)
            ->where('transport_driver_id', $driver->id)
            ->whereBetween('trip_date', [$from->toDateString(), $to->toDateString()])
            ->with(['route:id,name', 'schedule:id,label,direction', 'vehicle:id,vehicle_number'])
            ->orderByDesc('trip_date')
            ->orderByDesc('started_at');

        // Summary over the WHOLE range, not the page — a driver scrolling to
        // page 3 should not watch their monthly totals change.
        $summary = (clone $query)->reorder()->selectRaw(
            'COUNT(*) AS trips,
             SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) AS completed,
             SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) AS abandoned,
             SUM(COALESCE(distance_km, 0)) AS distance_km,
             SUM(COALESCE(student_picked, 0)) AS students_picked,
             SUM(CASE WHEN COALESCE(delay_minutes, 0) <= 5 THEN 1 ELSE 0 END) AS on_time',
            [VehicleTrip::STATUS_COMPLETED, VehicleTrip::STATUS_ABANDONED]
        )->first();

        $trips = $query->paginate($data['per_page'] ?? 20);

        $counted = (int) ($summary->trips ?? 0);

        return response()->json([
            'status' => 'success',
            'data' => [
                'from' => $from->toDateString(),
                'to' => $to->toDateString(),
                'summary' => [
                    'trips' => $counted,
                    'completed' => (int) ($summary->completed ?? 0),
                    // Surfaced rather than hidden: a driver who keeps forgetting
                    // to press Stop should be able to see it before the office
                    // raises it with them.
                    'abandoned' => (int) ($summary->abandoned ?? 0),
                    'distance_km' => round((float) ($summary->distance_km ?? 0), 1),
                    'students_picked' => (int) ($summary->students_picked ?? 0),
                    'on_time_pct' => $counted > 0
                        ? (int) round(((int) ($summary->on_time ?? 0)) / $counted * 100)
                        : null,
                ],
                'trips' => collect($trips->items())->map(fn (VehicleTrip $t) => [
                    'id' => $t->id,
                    'trip_date' => $t->trip_date instanceof \Carbon\CarbonInterface
                        ? $t->trip_date->toDateString()
                        : $t->trip_date,
                    'direction' => $t->direction,
                    'label' => $t->schedule?->label ?: ucfirst((string) $t->direction),
                    'route_name' => $t->route?->name,
                    'vehicle_number' => $t->vehicle?->vehicle_number,
                    'status' => $t->status,
                    'started_at' => $t->started_at?->format('H:i'),
                    'ended_at' => $t->ended_at?->format('H:i'),
                    'delay_minutes' => $t->delay_minutes,
                    'distance_km' => $t->distance_km !== null ? (float) $t->distance_km : null,
                    'student_total' => $t->student_total,
                    'student_picked' => $t->student_picked,
                    'student_absent' => $t->student_absent,
                    'closed_by' => $t->closed_by,
                ])->values(),
                'pagination' => [
                    'page' => $trips->currentPage(),
                    'last_page' => $trips->lastPage(),
                    'total' => $trips->total(),
                ],
            ],
        ]);
    }
}
