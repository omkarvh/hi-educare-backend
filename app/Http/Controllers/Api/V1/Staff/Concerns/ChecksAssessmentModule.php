<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Staff\Concerns;

use Illuminate\Http\Request;

/**
 * Staff-app module gate for Continuous Assessment.
 *
 * Mirrors the convention used by the other staff API controllers
 * (PtmController, LessonPlanController, …): instead of the route-level
 * `module:assessment` middleware — whose 403 body the mobile app does not
 * recognise — each action calls {@see ensureAssessmentModule()} which aborts
 * with the `module_disabled` shape the Flutter repository keys off.
 */
trait ChecksAssessmentModule
{
    protected function ensureAssessmentModule(Request $request): void
    {
        $school = $request->user()?->school;

        if (!$school || !$school->isModuleEnabled('assessment')) {
            abort(response()->json([
                'error'   => 'module_disabled',
                'message' => 'The Continuous Assessment module is currently disabled for your school.',
            ], 403));
        }
    }
}
