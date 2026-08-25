<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

/*
|--------------------------------------------------------------------------
| CONSOLE COMMANDS & SCHEDULER
|--------------------------------------------------------------------------
|
| This file defines all scheduled tasks (crons) for the system.
| The scheduler auto-detects VPS vs Shared Hosting via the .env variable:
|
|   QUEUE_WORKER_MODE=supervisor   →  VPS mode  (Supervisor runs queue:work permanently)
|   QUEUE_WORKER_MODE=scheduler    →  Shared Hosting mode (scheduler spawns queue:work)
|
| DOCUMENTATION OF AVAILABLE CRONS:
| =========================================================================
| 1.  attendance:fetch-zkteco        | Syncs biometric machines IP-to-DB.
| 2.  school:process-scheduled-tasks | Processes per-school summary/backups.
| 3.  attendance:process-biometric   | Converts raw logs to student attendance.
| 4.  gps:simulate-ping              | Simulates live bus tracking for demo.
| 5.  subscription:process-expirations| SaaS lifecycle (Reminders/Lockouts).
| 6.  fees:calculate-fines           | Automatically applies late fee fines.
| 7.  school:send-daily-summary      | Sends financial summary emails to admins.
| 8.  backup:clean                   | Deletes database backups older than 30 days.
| 9.  audit:prune                    | Cleans old activity logs (90 days).
| 10. fees:send-reminders            | Monthly fee due notifications to parents.
| 11. fees:send-invoices             | Monthly fee invoice generation.
| 12. school:backup                  | Manual trigger for school data backup.
| =========================================================================
|
| INSTALLATION GUIDE:
|
| ┌──────────────────────────────────────────────────────────────────┐
| │  OPTION A: VPS / DEDICATED SERVER (Recommended)                │
| ├──────────────────────────────────────────────────────────────────┤
| │                                                                │
| │  1. Set in .env:                                               │
| │     QUEUE_WORKER_MODE=supervisor                               │
| │                                                                │
| │  2. Add crontab entry:                                         │
| │     * * * * * cd /www/wwwroot/project && php artisan           │
| │       schedule:run >> /dev/null 2>&1                           │
| │                                                                │
| │  3. Create Supervisor config (see supervisor.conf below)       │
| │     This keeps queue:work running permanently — no boot cost.  │
| │                                                                │
| │  CPU Impact: ~1 PHP boot/min (scheduler only)                  │
| │  Queue: Persistent worker (0 boot overhead per job)            │
| └──────────────────────────────────────────────────────────────────┘
|
| ┌──────────────────────────────────────────────────────────────────┐
| │  OPTION B: SHARED HOSTING (cPanel / Plesk)                     │
| ├──────────────────────────────────────────────────────────────────┤
| │                                                                │
| │  1. Set in .env:                                               │
| │     QUEUE_WORKER_MODE=scheduler                                │
| │                                                                │
| │  2. Add cron job in hosting panel:                             │
| │     * * * * * php /path/to/artisan schedule:run                │
| │       >> /dev/null 2>&1                                        │
| │                                                                │
| │  CPU Impact: ~2 PHP boots/min (scheduler + queue:work)         │
| │  Queue: Short-lived worker per minute tick (acceptable)        │
| └──────────────────────────────────────────────────────────────────┘
|
*/

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

/*
|--------------------------------------------------------------------------
| QUEUE WORKER — SHARED HOSTING ONLY
|--------------------------------------------------------------------------
|
| On VPS with Supervisor, queue:work runs permanently — no need for this.
| On shared hosting, we spawn a short-lived queue:work via the scheduler.
|
| Flags:
|   --stop-when-empty  : Worker dies when queue is clear (no hanging process)
|   --max-time=55      : Auto-dies after 55s to prevent overlap with next tick
|   --sleep=3          : Polls queue every 3s instead of continuous spin
|   --tries=3          : Retry failed jobs 3x before moving to failed_jobs
|   --memory=128       : Kill worker if it exceeds 128MB (prevents runaway jobs)
|
| withoutOverlapping() : Only 1 worker runs at a time
| runInBackground()    : schedule:run doesn't wait for this to finish
|
*/
if (env('QUEUE_WORKER_MODE', 'scheduler') === 'scheduler') {
    // --memory bumped to 256 so large bulk imports (500-1000 students, ZIP photo
    // extraction) don't get OOM-killed mid-run. Per-job $timeout/$tries on the
    // import jobs override the worker defaults, so they aren't cut off at 60s or
    // retried into partial duplicates.
    Schedule::command('queue:work --stop-when-empty --max-time=55 --sleep=3 --tries=3 --memory=256')
        ->everyMinute()
        ->withoutOverlapping()
        ->runInBackground()
        ->description('[Shared Hosting] Process background jobs if any exist');
}

/*
|--------------------------------------------------------------------------
| HIGH-FREQUENCY TASKS (Every 1-2 Minutes)
|--------------------------------------------------------------------------
|
| These are the most CPU-sensitive tasks. All MUST have:
|   - withoutOverlapping()  : Prevent process stacking
|   - runInBackground()     : Don't block the scheduler
*/

// 1. Process per-school backups and daily summaries
//    Runs every minute to check if any school's configured summary_time matches now.
//    Most invocations find 0 matching schools and return instantly (<50ms).
//    When summaries ARE generated, it runs synchronously (DailySummaryService),
//    so withoutOverlapping() is critical to prevent stacking.
Schedule::command('school:process-scheduled-tasks')
    ->everyMinute()
    ->withoutOverlapping()
    ->runInBackground()
    ->description('Process per-school backups and daily summaries');

// 2. Process raw biometric logs into structured attendance
//    Dispatches ProcessBiometricAttendance job to the QUEUE (async).
//    The command itself is fast (just dispatches), but the job processes
//    up to 500 logs with DB transactions. ShouldBeUnique on the job class
//    prevents duplicate concurrent processing in the queue.
//    everyTwoMinutes() gives each batch breathing room.
Schedule::command('attendance:process-biometric')
    ->everyTwoMinutes()
    ->withoutOverlapping()
    ->runInBackground()
    ->description('Process raw biometric logs into structured attendance');

// 2a. Rescue device commands stuck in 'processing' (device fetched but never
//     ACK'd) so enrollment never hangs on "Queued" forever.
Schedule::command('biometric:requeue-stale-commands')
    ->everyFiveMinutes()
    ->withoutOverlapping()
    ->runInBackground()
    ->description('Requeue stale biometric device commands');

// 2b. Send live class reminders starting in 30 minutes
Schedule::job(\App\Jobs\SendLiveClassReminder::class)
    ->everyFiveMinutes()
    ->description('Send live class reminders starting in 30 minutes');

/*
|--------------------------------------------------------------------------
| MEDIUM-FREQUENCY TASKS (Every 30 Minutes)
|--------------------------------------------------------------------------
*/

// 3. Sync active biometric machines with the database
//    Connects to ZKTeco devices over network (can be slow/hang if device offline).
Schedule::command('attendance:fetch-zkteco')
    ->everyThirtyMinutes()
    ->withoutOverlapping()
    ->runInBackground()
    ->description('Sync active biometric machines with the database');

/*
|--------------------------------------------------------------------------
| DAILY TASKS (Staggered Off-Peak Hours)
|--------------------------------------------------------------------------
|
| These run once per day at specific times, staggered to avoid overlap.
| Midnight → 5 AM window for maintenance tasks.
| 9 AM → for user-facing notifications.
*/

// 4. SaaS Subscription Management
Schedule::command('subscription:process-expirations')
    ->dailyAt('00:00')
    ->description('Subscription Reminders & Lockout Management');

// 4b. Keep the log files writable by BOTH php-fpm and cron/root.
// The `daily` driver creates a new laravel-Y-m-d.log at midnight and whoever
// writes first owns it; when that is root's cron, php-fpm can no longer append
// and every page 500s with "could not be opened in append mode". Hourly (not
// daily) on purpose: it must run whichever side of midnight the rollover
// happens on, and it must also heal a file that has already gone bad mid-day.
// Cheap — it touches at most three files. See docs/LOG_PERMISSIONS_FIX.md.
Schedule::command('logs:repair')
    ->hourly()
    ->withoutOverlapping()
    ->description('Keep storage/logs files writable by both the web user and cron');

// 4b2. Chase bus runs that nobody started.
// Every minute, because the ladder is expressed in minutes from the scheduled
// start (T-30 reminder … T+15 marked missed) and a coarser tick would miss
// rungs entirely. Cheap: it only looks at schedules due today whose trip has
// not been started, and each rung is written behind a unique index so it can
// fire at most once per schedule per day.
Schedule::command('transport:trip-adherence-scan')
    ->everyMinute()
    ->withoutOverlapping()
    ->runInBackground()
    ->description('Alert/escalate when a scheduled bus run has not started');

// 4c. Close bus trips a driver forgot to stop.
// Hourly, not daily: a trip left open makes the bus look on-route to parents
// and poisons every distance/punctuality figure derived from it, so the window
// where that is visible should be short. The command itself is cheap — it only
// looks at trips still in_progress past the cutoff.
Schedule::command('transport:close-abandoned-trips')
    ->hourly()
    ->withoutOverlapping()
    ->description('Close vehicle trips left running by the driver');

// 4d. Chase expiring vehicle paperwork (insurance, fitness, permit, PUC).
// Once a day is right: these are dated in weeks, not minutes, and the command
// sends ONE digest per school rather than one push per document. The noise
// control lives in the command (`last_reminded_on` + a weekly repeat), not
// here — an already-expired document is escalated daily because a bus on the
// road without valid insurance is a legal problem, not a reminder.
Schedule::command('transport:document-reminders')
    ->dailyAt('07:15')
    ->withoutOverlapping()
    ->runInBackground()
    ->description('Warn about vehicle documents expiring or expired');

// 5. Clean up stale FCM device tokens
Schedule::command('fcm:clean-stale-tokens')
    ->dailyAt('00:30')
    ->description('Clean up stale or inactive FCM device tokens');

// 6. (RETIRED) fees:calculate-fines
// Late fines are DYNAMIC in this system — computed on the fly via
// StudentFeeItem::calculateFine() and never stored as "owed". The old cron
// instead wrote fines into fine_amount (which the collection flow uses for
// "fine collected") and baked them into due_amount (which recalculate() and
// CollectFeeController deliberately keep fine OUT of). Running it nightly
// double-counted fines and re-corrupted data every day. See CalculateFines.php.
// Intentionally NOT scheduled. Run `php artisan fees:repair-data` once to clean
// any historical pollution left by this job.

// 7. Send daily financial summaries
// Runs hourly; the command itself decides which schools are due this hour
// based on each school's own daily_summary_time + timezone (opt-in via
// daily_summary_enabled). The report always covers the *previous* day.
Schedule::command('school:send-daily-summary')
    ->hourly()
    ->description('Send daily financial summaries to schools (per-school time)');

// 8. Clean up old backups
Schedule::command('backup:clean')
    ->dailyAt('03:00')
    ->description('Clean up old database backups (30 days retention)');

// 7b. NSFW / Content Safety — discover new images then classify them. Both
//     commands self-skip when the module is disabled, so this is a cheap no-op
//     until a superadmin turns it on. Sweep first (enqueue), then scan (classify
//     with the auto-detected server engine); flagged images are auto-quarantined.
Schedule::command('nsfw:sweep')
    ->everyThirtyMinutes()
    ->withoutOverlapping()
    ->description('Discover new images and enqueue them for NSFW scanning');

Schedule::command('nsfw:scan')
    ->everyThirtyMinutes()
    ->withoutOverlapping()
    ->description('Classify pending images for NSFW content (server engine)');

// 8a. Scheduled FULL-SYSTEM database backup (Backup Center)
//     Config lives in the settings table (sysbackup_*), managed from
//     Superadmin → Server & Health → Backups. Settings are read fail-safe:
//     if the DB is unreachable the schedule simply doesn't register.
try {
    $sysBackup = \App\Http\Controllers\SuperAdmin\BackupCenterController::scheduleSettings();

    if ($sysBackup['enabled']) {
        $event = Schedule::command('system:backup-database', ['--keep' => $sysBackup['keep_days']])
            ->runInBackground()
            ->withoutOverlapping()
            ->description('Full-system database backup (Backup Center schedule)');

        if ($sysBackup['frequency'] === 'daily') {
            $event->dailyAt($sysBackup['time']);
        } else {
            $event->weeklyOn($sysBackup['day'], $sysBackup['time']);
        }
    }
} catch (\Throwable $e) {
    // Never let backup scheduling break the scheduler itself.
}

// 8b. Post monthly fixed-asset depreciation (1st of each month)
Schedule::command('assets:run-depreciation')
    ->monthlyOn(1, '02:30')
    ->description('Post monthly depreciation entries for all fixed assets');

// 8c. Surface upcoming/overdue asset maintenance (daily)
Schedule::command('assets:maintenance-reminders')
    ->dailyAt('06:00')
    ->description('Summarise upcoming and overdue asset maintenance schedules');

// 8d. Remind lead owners about admission follow-ups due today/overdue (daily, opt-in per school)
Schedule::command('leads:send-followup-reminders')
    ->dailyAt('07:00')
    ->description('Remind counsellors about admission follow-up tasks due today or overdue');

// 8e. Recompute statutory compliance-document statuses; surface expiring/expired (daily)
Schedule::command('compliance:scan-documents')
    ->dailyAt('06:30')
    ->description('Recompute compliance document statuses and surface expiring/expired documents');

// 9. Prune old biometric snapshots and monitoring logs (7-day retention)
Schedule::call(function () {
    $cutoff = now()->subDays(7);

    // Delete old face detection log records
    \App\Models\School\FaceDetectionLog::where('detected_at', '<', $cutoff)->delete();

    // Delete old snapshot files from storage
    $basePath = storage_path('app/public/biometric-snapshots');
    if (is_dir($basePath)) {
        $schoolDirs = glob($basePath . '/*', GLOB_ONLYDIR);
        foreach ($schoolDirs as $schoolDir) {
            $dateDirs = glob($schoolDir . '/*', GLOB_ONLYDIR);
            foreach ($dateDirs as $dateDir) {
                $dirDate = basename($dateDir);
                try {
                    if (\Carbon\Carbon::parse($dirDate)->lt($cutoff)) {
                        \Illuminate\Support\Facades\File::deleteDirectory($dateDir);
                    }
                } catch (\Throwable $e) {
                    // Skip unparseable directory names
                }
            }
        }
    }

    \Illuminate\Support\Facades\Log::info('Snapshot Prune: Cleaned monitoring data older than 7 days.');
})->dailyAt('03:30')->name('snapshot:prune')->description('Prune old biometric snapshots and monitoring logs (7-day retention)');

// 9a. Prune old processed biometric raw logs + finished device commands so the
//     raw device feed doesn't grow without bound (attendance itself is untouched).
Schedule::command('biometric:prune-logs')
    ->dailyAt('03:45')
    ->description('Prune old processed biometric logs and finished commands');

// 10. Prune audit trail logs
Schedule::command('audit:prune')
    ->dailyAt('04:00')
    ->description('Prune old audit trail logs');

// 10b. Delete expired bulk marksheet / admit card PDFs. Their notification tells
//      the admin the link lasts 24 hours; without this, nothing ever removed them
//      and a single exam season left hundreds of ~5 MB files on disk.
Schedule::command('documents:prune-bulk --hours=24')
    ->dailyAt('04:20')
    ->description('Delete expired bulk marksheet and admit card PDFs');

// 10a. Watchdog: fail bulk-import tasks (students/photos/documents/staff) left
//      frozen on "processing" by a hard-killed worker (OOM / restart / kill -9).
//      Healthy long imports heartbeat every 25 rows, so only truly dead tasks
//      (no progress for 30 min) are reaped.
Schedule::command('imports:reap-stuck --minutes=30')
    ->everyTenMinutes()
    ->withoutOverlapping()
    ->runInBackground()
    ->description('Fail bulk-import tasks stuck on processing after a worker died');

// 10b. Watchdog: close CCTV live-view sessions whose viewer vanished (killed
//      browser, dead battery, lost connection) and revoke their stream tokens.
//      Without it the access log shows people still watching a classroom days
//      later — a log that lies is worse than no log.
Schedule::command('cctv:reap-sessions')
    ->everyFiveMinutes()
    ->withoutOverlapping()
    ->runInBackground()
    ->description('Close abandoned CCTV view sessions and revoke their stream tokens');

// 10b. Auto-generate face vectors from profile photos (requires Node.js)
Schedule::command('face:generate-vectors --limit=100')
    ->dailyAt('04:30')
    ->withoutOverlapping()
    ->runInBackground()
    ->description('Generate face vectors from profile photos for face login');

// 10c. Open the next cycle of due recurring surveys (feedback forms) and re-invite.
//      Idempotent — a missed day self-heals on the next run.
Schedule::command('surveys:open-due-cycles')
    ->dailyAt('06:15')
    ->withoutOverlapping()
    ->runInBackground()
    ->description('Open the next cycle of due recurring surveys and re-invite recipients');

// 11. Student Birthday Notifications
Schedule::command('student:send-birthday-notifications')
    ->dailyAt('09:00')
    ->description('Send birthday notifications to parents');

// 11b. Staff Birthday Notifications
Schedule::command('staff:send-birthday-notifications')
    ->dailyAt('09:00')
    ->description('Send birthday notifications to staff members');

// 11c. Festival greeting cards (Engagement). Runs hourly; each school fires
//      only when "now" in its OWN timezone matches its configured send_time,
//      and only for festivals it opted into. Idempotent per festival per day.
Schedule::command('engagement:send-festival-greetings')
    ->hourly()
    ->withoutOverlapping()
    ->runInBackground()
    ->description('Send festival greeting cards on each festival day (per-school timezone)');

// 12. Platform Telegram Daily Summary (Superadmin)
Schedule::command('platform:daily-summary')
    ->dailyAt('21:00')
    ->description('Send platform-wide daily summary to Superadmin via Telegram');

// 12b. Notify parents when a scheduled exam result release time has passed
Schedule::command('exams:release-scheduled-results')
    ->everyFifteenMinutes()
    ->withoutOverlapping()
    ->description('Send notifications for exam results whose scheduled release time has arrived');

/*
|--------------------------------------------------------------------------
| MONTHLY TASKS
|--------------------------------------------------------------------------
*/

// 13. Monthly fee invoices (before reminders so invoices are generated first)
Schedule::command('fees:send-invoices')
    ->monthlyOn(1, '08:00')
    ->description('Generate and send monthly fee invoices');

// 14. Monthly fee reminders
Schedule::command('fees:send-reminders')
    ->monthlyOn(1, '09:00')
    ->description('Send monthly fee due reminders to parents');

/*
|--------------------------------------------------------------------------
| WEEKLY TASKS
|--------------------------------------------------------------------------
*/

// 15. Lesson plan submission reminders
//     Runs hourly; each school fires only when "now" matches its configured
//     reminder_day + reminder_time (Settings → Lesson Planner), so the per-school
//     weekly schedule is data-driven rather than hardcoded here.
Schedule::command('lesson-plans:send-reminders')
    ->hourly()
    ->withoutOverlapping()
    ->runInBackground()
    ->description('Remind teachers to submit lesson plans for the coming week');

/*
|--------------------------------------------------------------------------
| SYSTEM SELF-TESTS (superadmin System Health Center)
|--------------------------------------------------------------------------
*/

// 16. Scheduled health self-tests — results shown on the System Health page.
//     After each run, transitions (ok→failed / failed→ok) are pushed to the
//     superadmin Telegram bot; steady states stay silent.
Schedule::command('health:check')
    ->everyThirtyMinutes()
    ->withoutOverlapping()
    ->description('Run system self-tests (DB, cache, disk, scheduler, PHP extensions)')
    ->then(function () {
        try {
            app(\App\Services\Alerts\HealthAlertEvaluator::class)->evaluate();
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::error('Health alert evaluation failed: ' . $e->getMessage());
        }
    });

// 16b. Telegram error digest — ONE summarized message per window of new log
//      errors (grouped by type), never per-error spam.
Schedule::command('alerts:error-digest')
    ->everyThirtyMinutes()
    ->withoutOverlapping()
    ->description('Send new log errors to the superadmin Telegram as a single digest');

// 17. Scheduler heartbeat — lets the ScheduleCheck detect a dead cron.
Schedule::command('health:schedule-check-heartbeat')
    ->everyMinute()
    ->description('Heartbeat proving the cron scheduler is alive');

// 18. Nightly storage-usage snapshot — powers the superadmin Storage Center
//     page, which reads the cached snapshot instead of walking the tree live.
Schedule::command('storage:scan')
    ->dailyAt('03:30')
    ->withoutOverlapping()
    ->description('Compute the platform storage-usage snapshot (modules, file types, DB tables)');
