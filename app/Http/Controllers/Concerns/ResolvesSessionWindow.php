<?php

namespace App\Http\Controllers\Concerns;

use App\Support\AcademicContext;
use Illuminate\Http\Request;

/**
 * Recipe-B session scoping for screens whose tables carry a date but no
 * academic_session_id FK (homework, classwork, notices, front-office logs…).
 *
 * Callers filter their date column with `whereBetween($col, $window)` when the
 * window is non-null, and expose a `?session=all` escape hatch in the UI.
 */
trait ResolvesSessionWindow
{
    /**
     * The effective session's [start-of-day, end-of-day] window.
     * Null when the user asked for all sessions (?session=all) or the
     * effective session is undated — callers skip filtering.
     */
    protected function sessionWindow(Request $request): ?array
    {
        return $request->query('session') === 'all'
            ? null
            : AcademicContext::effectiveWindow();
    }
}
