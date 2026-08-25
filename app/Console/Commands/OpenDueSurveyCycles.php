<?php

namespace App\Console\Commands;

use App\Services\Survey\SurveyRecurrenceService;
use Illuminate\Console\Command;

/**
 * Opens the next cycle of every due recurring survey (feedback forms). Scheduled
 * daily; each run is idempotent, so a missed day self-heals on the next tick.
 */
class OpenDueSurveyCycles extends Command
{
    protected $signature = 'surveys:open-due-cycles';

    protected $description = 'Open the next cycle of due recurring surveys and re-invite recipients';

    public function handle(SurveyRecurrenceService $service): int
    {
        $result = $service->openDueCycles();

        $this->info("Recurring surveys: {$result['opened']} cycle(s) opened, {$result['invited']} invitation(s) created.");

        return self::SUCCESS;
    }
}
