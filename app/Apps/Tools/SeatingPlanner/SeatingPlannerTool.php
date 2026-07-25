<?php

declare(strict_types=1);

namespace App\Apps\Tools\SeatingPlanner;

use App\Apps\Core\BaseTool;

/**
 * Seating Arrangement Generator — auto-generates exam-hall seating with class
 * interleaving and prints the day-of artifacts (charts, door lists, invigilator
 * attendance sheets, and bulk-grid seat slips).
 *
 * Reads core tables only (per BaseTool contract). All tool data lives in
 * `apps_seating_*` / `apps_exam_halls` tables.
 */
class SeatingPlannerTool extends BaseTool
{
    public function key(): string
    {
        return 'seating_planner';
    }

    public function name(): string
    {
        return 'Seating Arrangement Generator';
    }

    public function description(): string
    {
        return 'Auto-generate exam hall seating with class interleaving and hall tickets.';
    }

    public function icon(): string
    {
        return 'fas fa-th';
    }

    public function route(): string
    {
        return 'school.apps.seating.index';
    }

    public function roles(): array
    {
        return ['school_admin', 'principal', 'teacher'];
    }

    public function category(): string
    {
        return 'utility';
    }

    public function version(): string
    {
        return '1.0.0';
    }
}
