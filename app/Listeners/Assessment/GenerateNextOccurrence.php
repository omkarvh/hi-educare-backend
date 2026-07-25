<?php

declare(strict_types=1);

namespace App\Listeners\Assessment;

use App\Events\Assessment\OccurrencePublished;
use App\Services\Assessment\OccurrenceGenerator;
use Illuminate\Support\Facades\Log;

/**
 * On publish, roll a recurring assessment forward to its next sitting.
 *
 * Defensive: a generation hiccup must never break the publish action, so any
 * failure is logged and swallowed.
 */
class GenerateNextOccurrence
{
    public function __construct(private OccurrenceGenerator $generator)
    {
    }

    public function handle(OccurrencePublished $event): void
    {
        try {
            $this->generator->generateNextFor($event->occurrence);
        } catch (\Throwable $e) {
            Log::warning('Assessment: failed to generate next occurrence', [
                'occurrence_id' => $event->occurrence->id,
                'error'         => $e->getMessage(),
            ]);
        }
    }
}
