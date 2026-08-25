<?php

namespace App\Console\Commands;

use App\Models\School;
use App\Services\Transport\AdherenceService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

/**
 * "Nobody started the bus."
 *
 * Runs every minute and walks the escalation ladder for every school in that
 * school's own timezone. Independent of the driver's phone on purpose — a local
 * alarm cannot help when the handset is switched off or the app was uninstalled.
 */
class ScanTripAdherence extends Command
{
    protected $signature = 'transport:trip-adherence-scan
                            {--school= : Limit to one school id}';

    protected $description = 'Alert and escalate when a scheduled bus run has not started';

    public function handle(AdherenceService $adherence): int
    {
        $schools = School::query()
            ->when($this->option('school'), fn ($q, $id) => $q->where('id', $id))
            ->where('status', 'active')
            ->get();

        $total = 0;

        foreach ($schools as $school) {
            try {
                $fired = $adherence->scanSchool($school);

                if ($fired) {
                    $total += count($fired);
                    $this->line("School {$school->id}: " . implode(', ', $fired));
                }
            } catch (\Throwable $e) {
                // One school's bad data must never stop every other school's
                // buses from being chased.
                Log::error("[Adherence] school {$school->id} scan failed: " . $e->getMessage());
                $this->error("School {$school->id}: {$e->getMessage()}");
            }
        }

        if ($this->getOutput()->isVerbose() || $total) {
            $this->info("Fired {$total} adherence stage(s).");
        }

        return self::SUCCESS;
    }
}
