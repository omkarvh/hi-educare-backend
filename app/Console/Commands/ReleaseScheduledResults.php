<?php

namespace App\Console\Commands;

use App\Jobs\SendExamResultNotifications;
use App\Models\ExamResultPublication;
use App\Models\ReportCardSetup;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;

/**
 * Fires parent notifications when a scheduled result release time arrives.
 *
 * Note: visibility itself is dynamic — ExamGateService compares "now" against
 * scheduled_release_at on every request, so results auto-appear at the scheduled
 * time without this cron. This command only sends the one-time "results are out"
 * notification, idempotently (notified_at guard).
 */
class ReleaseScheduledResults extends Command
{
    protected $signature = 'exams:release-scheduled-results';

    protected $description = 'Notify parents when a scheduled exam result release time has passed.';

    public function handle(): int
    {
        $now = Carbon::now();

        $due = ExamResultPublication::where('is_published', true)
            ->whereNull('notified_at')
            ->whereNotNull('scheduled_release_at')
            ->where('scheduled_release_at', '<=', $now)
            ->get();

        $this->info("{$due->count()} scheduled release(s) due.");

        foreach ($due as $publication) {
            $setups = ReportCardSetup::where('is_published', true)
                ->whereHas('exams', fn ($q) => $q->where('exam_id', $publication->exam_id))
                ->get();

            foreach ($setups as $setup) {
                SendExamResultNotifications::dispatch($setup);
            }

            $publication->update(['notified_at' => $now]);
            $this->line("  • exam #{$publication->exam_id}: notified ({$setups->count()} report card(s)).");
        }

        return self::SUCCESS;
    }
}
