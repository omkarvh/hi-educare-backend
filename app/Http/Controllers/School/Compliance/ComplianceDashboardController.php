<?php

namespace App\Http\Controllers\School\Compliance;

use App\Http\Controllers\Controller;
use App\Services\Compliance\ComplianceActionService;
use App\Services\Compliance\ComplianceRuleEngine;
use App\Services\Compliance\FieldLayerService;
use App\Services\Compliance\Packs\FieldDefinition;
use App\Services\Compliance\PackRegistry;
use App\Services\Compliance\ReadinessScoreService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Compliance & Governance overview.
 *
 * The headline is the ACTION QUEUE — what to fix next, ranked — not the score
 * rings. Scores tell you where you stand; the queue is what you came here to
 * do. Everything below it (packs, field counts) is context.
 */
class ComplianceDashboardController extends Controller
{
    public function __construct()
    {
        $this->middleware('permission:compliance.view');
    }

    public function index(
        Request $request,
        FieldLayerService $fields,
        PackRegistry $registry,
        ComplianceRuleEngine $engine,
        ReadinessScoreService $scores,
        ComplianceActionService $actions
    ) {
        $school = Auth::user()->school;

        $installed = $fields->installedPacks($school);
        $primary   = $fields->primaryPack($school);

        $counts = [
            'student' => $fields->activeFields($school, FieldDefinition::APPLIES_STUDENT)->count(),
            'staff'   => $fields->activeFields($school, FieldDefinition::APPLIES_STAFF)->count(),
            'school'  => $fields->activeFields($school, FieldDefinition::APPLIES_SCHOOL)->count(),
        ];

        $readiness = empty($installed) ? null : $scores->forSchool($school);
        $queue     = $actions->forSchool($school, fresh: $request->boolean('refresh'));

        return view('school.compliance.dashboard', [
            'installed'      => $installed,
            'primary'        => $primary,
            'availableCount' => count($registry->all()),
            'counts'         => $counts,
            'validation'     => $engine->storedCounts($school),
            'validatorRun'   => $engine->hasEverRun($school),
            'readiness'      => $readiness,
            'queue'          => $queue,
        ]);
    }

    /** "Why this module?" — graphical explainer + walkthrough. */
    public function guide(FieldLayerService $fields, PackRegistry $registry)
    {
        $school = Auth::user()->school;

        return view('school.compliance.guide', [
            'hasPacks'       => count($fields->installedPacks($school)) > 0,
            'availableCount' => count($registry->all()),
        ]);
    }
}
