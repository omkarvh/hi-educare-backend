<?php

namespace App\Services\Survey;

use App\Enums\Survey\SurveyStatus;
use App\Models\Survey\Survey;
use App\Scopes\SchoolScope;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Log;

/**
 * Opens the next cycle of every due recurring survey (feedback forms). Runs from
 * cron with no auth context, so it queries across all schools with the tenant
 * scope removed and delegates the school-explicit recipient resolution to
 * SurveyPublisher.
 */
class SurveyRecurrenceService
{
    public function __construct(private readonly SurveyPublisher $publisher)
    {
    }

    /**
     * @return array{opened: int, invited: int} how many cycles opened and total invites created.
     */
    public function openDueCycles(?Carbon $now = null): array
    {
        $now ??= now();
        $opened = 0;
        $invited = 0;

        $due = Survey::withoutGlobalScope(SchoolScope::class)
            ->where('status', SurveyStatus::Published->value)
            ->whereNotNull('recurrence')
            ->get()
            ->filter(fn (Survey $s) => $this->isDue($s, $now));

        foreach ($due as $survey) {
            try {
                $invited += $this->openCycle($survey, $now);
                $opened++;
            } catch (\Throwable $e) {
                Log::error("Survey recurrence failed for #{$survey->id}: " . $e->getMessage());
            }
        }

        return ['opened' => $opened, 'invited' => $invited];
    }

    private function isDue(Survey $survey, Carbon $now): bool
    {
        $freq = $survey->recurrence['freq'] ?? null;
        $nextRun = $survey->recurrence['next_run_at'] ?? null;

        if (!SurveyCycle::isValidFrequency($freq) || !$nextRun) {
            return false;
        }

        return Carbon::parse($nextRun)->lte($now);
    }

    /** Open one new cycle for a due survey; returns invites created. Idempotent. */
    private function openCycle(Survey $survey, Carbon $now): int
    {
        $freq = $survey->recurrence['freq'];
        $newCycle = SurveyCycle::cycleKey($freq, $now);

        // Already opened this period (a double cron tick) — just advance the clock.
        $alreadyOpened = $survey->invitations()->where('cycle_key', $newCycle)->exists();

        $invited = $alreadyOpened ? 0 : $this->publisher->publish($survey, $newCycle);

        $recurrence = (array) $survey->recurrence;
        $recurrence['next_run_at'] = SurveyCycle::nextRunAt($freq, $now)->toIso8601String();
        $recurrence['last_cycle'] = $newCycle;
        $survey->forceFill(['recurrence' => $recurrence])->save();

        return $invited;
    }
}
