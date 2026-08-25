<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Staff;

use App\Http\Controllers\Api\V1\Concerns\RespondsToSurveys;
use App\Http\Controllers\Controller;

/**
 * Staff-app respondent side of the Feedback & Surveys module.
 *
 * All behaviour lives in RespondsToSurveys (shared with the parent app) — access
 * is gated purely by invitation ownership, so a staff member sees only the
 * surveys addressed to them (teacher evaluations, staff pulse, suggestion box…).
 */
class SurveyController extends Controller
{
    use RespondsToSurveys;

    protected function responseSource(): string
    {
        return 'staff_app';
    }
}
