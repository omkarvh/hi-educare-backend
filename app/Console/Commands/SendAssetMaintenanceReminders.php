<?php

namespace App\Console\Commands;

use App\Models\AssetMaintenanceSchedule;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class SendAssetMaintenanceReminders extends Command
{
    protected $signature = 'assets:maintenance-reminders';

    protected $description = 'Surface upcoming and overdue asset maintenance schedules (per-school summary).';

    public function handle(): int
    {
        // No Auth context in the scheduler → SchoolScope does not filter, so this
        // sweeps every school. is_due/is_overdue are derived per schedule.
        $due = AssetMaintenanceSchedule::dueSoon()->with('asset')->get();

        if ($due->isEmpty()) {
            $this->info('No maintenance due within reminder windows.');

            return self::SUCCESS;
        }

        $bySchool = $due->groupBy('school_id');
        foreach ($bySchool as $schoolId => $schedules) {
            $overdue = $schedules->filter->is_overdue->count();

            Log::info('Asset maintenance reminder', [
                'school_id' => $schoolId,
                'due'       => $schedules->count(),
                'overdue'   => $overdue,
            ]);
            $this->line("School #{$schoolId}: {$schedules->count()} due ({$overdue} overdue)");

            // Extension point: dispatch in-app/email notifications to each
            // schedule's assigned_to user here. Kept out of the cron for now so
            // the reminder surfaces through the dashboard + maintenance views
            // (real-time) without coupling to the notification-template system.
        }

        $this->info("Processed {$due->count()} due schedule(s) across {$bySchool->count()} school(s).");

        return self::SUCCESS;
    }
}
