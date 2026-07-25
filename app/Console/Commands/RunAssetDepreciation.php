<?php

namespace App\Console\Commands;

use App\Services\Asset\DepreciationService;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;

class RunAssetDepreciation extends Command
{
    protected $signature = 'assets:run-depreciation {--date= : Post depreciation as of this date (Y-m-d); defaults to today}';

    protected $description = 'Post monthly depreciation entries for all eligible fixed assets across every school.';

    public function handle(DepreciationService $service): int
    {
        $asOf = $this->option('date') ? Carbon::parse($this->option('date')) : Carbon::today();
        $this->info("Running asset depreciation as of {$asOf->toDateString()}…");

        // No Auth context in the scheduler, so the SchoolScope does not filter —
        // this intentionally processes every school. The service stamps school_id
        // explicitly on each entry, so cross-tenant integrity is preserved.
        $summary = $service->runAll($asOf);

        $this->info("Processed {$summary['processed']} asset(s); posted {$summary['entries']} entry(ies).");

        if (! empty($summary['skipped'])) {
            $this->warn(count($summary['skipped']) . ' asset(s) skipped:');
            foreach (array_slice($summary['skipped'], 0, 20) as $row) {
                $this->line("  • {$row['asset']} — {$row['reason']}");
            }
        }

        return self::SUCCESS;
    }
}
