<?php

namespace App\Http\Controllers\Api\V1\Concerns;

use App\Services\Academic\AcademicYearService;

/**
 * Mobile-API session scoping: API responses ALWAYS reflect the school's
 * CURRENT academic session — the web panel's session pin never applies here
 * (ApplyAcademicContext only runs in the `school` web group), and there is
 * deliberately no `?session=all` escape. A future staff-app
 * `X-Academic-Session` header (Phase 3) would land in these two methods.
 *
 * The school is resolved from the authenticated (token) user.
 */
trait ScopesToCurrentSession
{
    /** The current session's id, or null when the school has none. */
    protected function currentSessionId(): ?int
    {
        return app(AcademicYearService::class)->currentOrNull()?->id;
    }

    /**
     * The current session's [start-of-day, end-of-day] date window for
     * tables without a session FK. Null when the school has no current
     * session or it is undated — callers skip filtering.
     */
    protected function currentSessionWindow(): ?array
    {
        return app(AcademicYearService::class)->currentOrNull()?->dateWindow();
    }
}
