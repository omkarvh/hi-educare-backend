<?php

declare(strict_types=1);

namespace App\Services\Assessment;

use App\Enums\Assessment\OccurrenceStatus;
use App\Models\AssessmentOccurrence;

/**
 * Expands a recurring assessment into its next dated sitting.
 *
 * Deliberately tiny: recurrence is `frequency + next_date`, no RRULE library.
 * Idempotent — guarded so a double-publish / reopen-republish can never create
 * duplicate future sittings.
 */
class OccurrenceGenerator
{
    /**
     * Generate the next sitting after a just-published occurrence, if the
     * assessment recurs and no later sitting already exists.
     */
    public function generateNextFor(AssessmentOccurrence $published): ?AssessmentOccurrence
    {
        $assessment = $published->assessment;
        if (!$assessment) {
            return null;
        }

        $frequency = $assessment->frequency;
        if (!$frequency || !$frequency->isRecurring()) {
            return null; // Once / Custom never auto-recur.
        }

        $next = $frequency->nextDate($published->scheduled_date);
        if ($next === null) {
            return null;
        }
        $nextDate = $next->toDateString();

        // Guard: never duplicate. Skip if any sitting already exists on/after the
        // computed date (covers double-publish and manually-added future sittings).
        $alreadyExists = $assessment->occurrences()
            ->whereDate('scheduled_date', '>=', $nextDate)
            ->exists();

        // Record the computed next date on the source occurrence either way.
        $published->forceFill(['next_date' => $nextDate])->save();

        if ($alreadyExists) {
            return null;
        }

        return $assessment->occurrences()->create([
            'scheduled_date' => $nextDate,
            'status'         => OccurrenceStatus::Scheduled->value,
        ]);
    }
}
