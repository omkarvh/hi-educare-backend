<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Parent;

use App\Http\Controllers\Api\V1\Concerns\RespondsToSurveys;
use App\Http\Controllers\Controller;

/**
 * Parent-app respondent side of the Feedback & Surveys module.
 *
 * Identical to the staff controller — the shared RespondsToSurveys trait is
 * user-centric, so a parent/guardian sees the surveys addressed to their own
 * account. A class survey reaches parents only when the school targeted it with
 * the "Parents" audience (see SurveyPublisher::parentUserIds); otherwise class
 * targets resolve to the students' own accounts.
 *
 * Note: this is NOT student-scoped like the other parent endpoints — a survey
 * invitation belongs to the parent User, not to a specific child.
 */
class SurveyController extends Controller
{
    use RespondsToSurveys;

    protected function responseSource(): string
    {
        return 'parent_app';
    }
}
