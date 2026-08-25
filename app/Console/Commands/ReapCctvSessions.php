<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\Cctv\CctvStreamService;
use Illuminate\Console\Command;

/**
 * Close CCTV view sessions whose client stopped reporting.
 *
 * A viewer normally ends a session explicitly, and a closing tab fires a beacon.
 * Neither survives a killed browser, a dead battery, or a dropped connection —
 * so without this sweep the access log would show people "watching" a classroom
 * days after they stopped, which is worse than no log at all: it is a log that
 * lies. The reaper also revokes those sessions' stream tokens, so an abandoned
 * session cannot be resumed from a cached URL.
 */
class ReapCctvSessions extends Command
{
    protected $signature = 'cctv:reap-sessions {--grace= : Seconds without a heartbeat before a session is closed}';

    protected $description = 'Close CCTV view sessions abandoned without a clean stop';

    public function handle(CctvStreamService $streams): int
    {
        $grace = (int) ($this->option('grace') ?: config('cctv.stale_session_grace_seconds', 180));

        $closed = $streams->reapStaleSessions($grace);

        $this->info("Closed {$closed} stale CCTV view session(s) (grace {$grace}s).");

        return self::SUCCESS;
    }
}
