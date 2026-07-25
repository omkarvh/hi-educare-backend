<?php

namespace App\Console\Commands;

use App\Models\School;
use App\Notifications\DailySummaryNotification;
use App\Services\DailySummaryService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Artisan;
use Carbon\Carbon;

class ProcessScheduledTasks extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'school:process-scheduled-tasks {--force : Force run all tasks regardless of time}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Process per-school scheduled backups and daily summaries.';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $now = Carbon::now();
        $currentTime = $now->format('H:i'); // Minute check
        $force = $this->option('force');

        $this->info("Processing scheduled tasks for time: {$currentTime}" . ($force ? " (FORCE MODE)" : ""));

        // 1. Process Daily Summaries
        $summaryQuery = School::where('daily_summary_enabled', true);

        if (!$force) {
            $summaryQuery->where('daily_summary_time', 'like', "{$currentTime}%");
        }

        $schoolsForSummary = $summaryQuery->get();

        foreach ($schoolsForSummary as $school) {
            $this->info("-> Dispatching Daily Summary for School: #{$school->id} ({$school->name})");
            try {
                $summaryData = (new DailySummaryService($school))->generateReport();
                $school->notify(new DailySummaryNotification($school, $summaryData));
            } catch (\Exception $e) {
                $this->error("Failed to send summary to School #{$school->id}: " . $e->getMessage());
            }
        }

        // 2. Process Backups
        // Using Artisan::queue to avoid blocking. The school:backup command handles multi-channel notify internally
        $backupQuery = School::where('backup_enabled', true);

        if (!$force) {
            $backupQuery->where('backup_time', 'like', "{$currentTime}%");
        }

        $schoolsForBackup = $backupQuery->pluck('id')->toArray();

        if (!empty($schoolsForBackup)) {
            $this->info("-> Dispatching Backups for Schools: " . implode(', ', $schoolsForBackup));
            Artisan::queue('school:backup', ['--school' => $schoolsForBackup]);
        }

        $this->info("Scheduled tasks processing complete.");
    }
}
