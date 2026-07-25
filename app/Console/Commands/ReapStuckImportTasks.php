<?php

namespace App\Console\Commands;

use App\Models\ImportTask;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

/**
 * Safety net for bulk imports (students, photos, documents, staff).
 *
 * A job normally marks its own ImportTask as completed/failed. But if the
 * worker is hard-killed (OS OOM kill, server restart, `kill -9`), the job's
 * failed() handler never runs and the task is left frozen on "processing"
 * forever. Healthy long-running imports heartbeat their progress every 25
 * rows, so any task that hasn't been touched for the threshold below is
 * genuinely dead and is moved to "failed".
 */
class ReapStuckImportTasks extends Command
{
    protected $signature = 'imports:reap-stuck {--minutes=30 : Mark imports failed after this many minutes with no progress}';

    protected $description = 'Fail bulk-import tasks stuck on pending/processing after a worker died';

    public function handle(): int
    {
        $minutes = (int) $this->option('minutes');
        $cutoff  = now()->subMinutes($minutes);

        $stuck = ImportTask::whereIn('status', ['pending', 'processing'])
            ->where('updated_at', '<', $cutoff)
            ->get();

        if ($stuck->isEmpty()) {
            $this->info('No stuck import tasks found.');
            return self::SUCCESS;
        }

        foreach ($stuck as $task) {
            $errors = $task->errors ?? [];
            $errors[] = sprintf(
                'Import marked failed by watchdog: no progress for over %d minutes (the queue worker likely '
                . 'timed out, ran out of memory, or was restarted). Processed %d of %d rows before stopping.',
                $minutes,
                (int) $task->processed_rows,
                (int) $task->total_rows
            );

            $task->update([
                'status' => 'failed',
                'errors' => $errors,
            ]);

            Log::warning('ReapStuckImportTasks: failed stuck import', [
                'import_task_id' => $task->id,
                'type'           => $task->type,
                'school_id'      => $task->school_id,
                'processed_rows' => $task->processed_rows,
                'total_rows'     => $task->total_rows,
            ]);
        }

        $this->info("Marked {$stuck->count()} stuck import task(s) as failed.");

        // Reaped tasks mean a worker died mid-import (OOM/restart) — worth a
        // heads-up, since affected schools will ask why their import "failed".
        try {
            $summary = $stuck->map(
                fn ($t) => "• {$t->type} (school {$t->school_id}): {$t->processed_rows}/{$t->total_rows} rows"
            )->implode("\n");

            app(\App\Services\Alerts\AlertService::class)->send(
                \App\Services\Alerts\AlertService::CATEGORY_HEALTH,
                "🟠 <b>Import watchdog: {$stuck->count()} stuck import(s) failed</b>\n"
                    . "A queue worker likely died mid-import (OOM or restart).\n\n"
                    . e($summary),
                dedupKey: 'imports-reaped',
                dedupMinutes: 60
            );
        } catch (\Throwable $e) {
            Log::error('Import watchdog alert failed: ' . $e->getMessage());
        }

        return self::SUCCESS;
    }
}
