<?php

namespace App\Console\Commands;

use App\Models\School;
use App\Models\VehicleTrip;
use App\Services\Transport\TripService;
use Carbon\Carbon;
use Illuminate\Console\Command;

/**
 * Close trips a driver forgot to end.
 *
 * Forgetting to press Stop is at least as common as forgetting to press Start
 * (plan §7 Layer 6) and is quietly more damaging: the bus shows as on-route all
 * night, parents see a phantom vehicle, and every distance / mileage /
 * punctuality figure derived from that trip is wrong.
 *
 * Such trips are marked `abandoned` rather than `completed` so reports can
 * exclude them instead of averaging in a 14-hour "run".
 */
class CloseAbandonedTrips extends Command
{
    protected $signature = 'transport:close-abandoned-trips
                            {--hours=8 : Close trips open longer than this}
                            {--dry-run : List what would be closed, change nothing}';

    protected $description = 'Close vehicle trips a driver left running';

    public function handle(TripService $trips): int
    {
        $hours = (int) $this->option('hours');
        $dryRun = (bool) $this->option('dry-run');

        // Evaluated per school in that school's own timezone: a UTC cutoff
        // decides "yesterday" at the wrong moment for everyone else (see the
        // all-zeros daily-summary bug this project already had once).
        $closed = 0;

        foreach (School::query()->get(['id', 'timezone']) as $school) {
            $tz = $school->timezone ?: config('app.timezone');
            $cutoff = Carbon::now($tz)->subHours($hours)->utc();

            $open = VehicleTrip::withoutGlobalScopes()
                ->where('school_id', $school->id)
                ->where('status', VehicleTrip::STATUS_IN_PROGRESS)
                ->where('started_at', '<=', $cutoff)
                ->get();

            foreach ($open as $trip) {
                $this->line(sprintf(
                    '%s trip #%d (bus %d) open since %s',
                    $dryRun ? 'WOULD CLOSE' : 'Closing',
                    $trip->id,
                    $trip->vehicle_id,
                    $trip->started_at?->toDateTimeString() ?? 'unknown'
                ));

                if (! $dryRun) {
                    $trips->end($trip, [
                        'status' => VehicleTrip::STATUS_ABANDONED,
                        'closed_by' => 'auto',
                    ]);
                }

                $closed++;
            }
        }

        $this->info(($dryRun ? 'Would close ' : 'Closed ') . $closed . ' abandoned trip(s).');

        return self::SUCCESS;
    }
}
