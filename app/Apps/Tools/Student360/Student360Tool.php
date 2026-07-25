<?php

declare(strict_types=1);

namespace App\Apps\Tools\Student360;

use App\Apps\Core\BaseTool;

/**
 * Student 360 View — session-independent unified student profile.
 *
 * Reads core tables only (per BaseTool contract). The student timeline lives
 * in `student_session`; this tool never duplicates it. App-owned data (notes,
 * snapshots) lives in `apps_student360_*` tables only.
 */
class Student360Tool extends BaseTool
{
    public function key(): string
    {
        return 'student_360';
    }

    public function name(): string
    {
        return 'Student 360 View';
    }

    public function description(): string
    {
        return 'Unified student profile — attendance, fees, marks, and notes in one page.';
    }

    public function icon(): string
    {
        return 'fas fa-user-circle';
    }

    public function route(): string
    {
        return 'school.apps.s360.index';
    }

    public function roles(): array
    {
        return ['school_admin', 'principal', 'teacher'];
    }

    public function category(): string
    {
        return 'insights';
    }

    public function version(): string
    {
        return '1.0.0';
    }
}
