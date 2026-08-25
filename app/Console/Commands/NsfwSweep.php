<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\Nsfw\NsfwModerationService;
use Illuminate\Console\Command;

/**
 * Discovery pass: find new images on the watched public paths and enqueue them
 * for scanning. Safe to run on a schedule — it only ever adds unseen files, never
 * re-scans. Actual classification is done by an engine (browser/Node/Chrome).
 */
class NsfwSweep extends Command
{
    protected $signature = 'nsfw:sweep {--limit= : Max images to enqueue this run}';

    protected $description = 'Discover new images on watched paths and enqueue them for NSFW scanning';

    public function handle(NsfwModerationService $service): int
    {
        if (!$service->isEnabled()) {
            $this->warn('NSFW module is disabled (Superadmin → Settings). Nothing to do.');
            return self::SUCCESS;
        }

        $limit = $this->option('limit') !== null ? (int) $this->option('limit') : null;

        $added = $service->sweep($limit);
        $this->info("NSFW sweep complete — {$added} new image(s) enqueued.");

        return self::SUCCESS;
    }
}
