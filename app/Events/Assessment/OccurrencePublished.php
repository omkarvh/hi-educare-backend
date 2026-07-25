<?php

declare(strict_types=1);

namespace App\Events\Assessment;

use App\Models\AssessmentOccurrence;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * Fired when an assessment sitting is published (results made visible).
 *
 * Decouples downstream reactions from the publish action. P2 listener:
 * auto-generate the next sitting for recurring assessments. Future: parent
 * notifications, optional report-card sync.
 */
class OccurrencePublished
{
    use Dispatchable, SerializesModels;

    public function __construct(public AssessmentOccurrence $occurrence)
    {
    }
}
