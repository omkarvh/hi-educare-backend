<?php

namespace App\Console\Commands;

use App\Models\School;
use App\Models\User;
use App\Services\DailySummaryService;
use App\Mail\DailyAccountSummary;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class SendDailySummary extends Command
{
    protected $signature = 'school:send-daily-summary
        {--school=* : Limit to specific school IDs}
        {--date= : Report date (Y-m-d); defaults to yesterday in each school timezone}
        {--force : Ignore the enabled flag and scheduled-time window (send now)}';

    protected $description = 'Generate and email a daily financial summary to school admins.';

    public function handle()
    {
        $schoolIds = $this->option('school');
        $force     = (bool) $this->option('force');

        $query = School::where('status', 'active');
        if ($schoolIds) {
            $query->whereIn('id', $schoolIds);
        }
        $schools = $query->get();

        if ($schools->isEmpty()) {
            $this->info('No active schools found to process.');
            return self::SUCCESS;
        }

        $sent = 0;
        $skipped = 0;

        foreach ($schools as $school) {
            // --- Opt-in / schedule gating (skipped when --force is passed) ---
            if (!$force) {
                if (!$school->daily_summary_enabled) {
                    $skipped++;
                    continue;
                }

                $channels = $school->daily_summary_channels ?: ['mail'];
                if (!in_array('mail', $channels, true)) {
                    $skipped++;
                    continue;
                }

                if (!$this->isDueNow($school)) {
                    $skipped++;
                    continue;
                }
            }

            $this->line("--- Processing School: #{$school->id} - {$school->name} ---");

            try {
                $tz   = $school->timezone ?: config('app.timezone', 'UTC');
                $date = $this->option('date')
                    ? Carbon::parse($this->option('date'), $tz)->startOfDay()
                    : Carbon::yesterday($tz);

                $reportData = (new DailySummaryService($school, $date))->generateReport();
                $reportData['brand'] = $this->brandFor($school);

                $recipients = $this->recipientsFor($school);
                if (empty($recipients)) {
                    $this->warn("-> No valid recipient email for school #{$school->id}; skipping.");
                    $skipped++;
                    continue;
                }

                Mail::to($recipients)->send(new DailyAccountSummary($reportData));
                $this->info('-> Summary queued for: ' . implode(', ', $recipients));
                $sent++;
            } catch (\Throwable $e) {
                $this->error("-> FAILED for school #{$school->id}: " . $e->getMessage());
                Log::error("Failed to send daily summary for school #{$school->id}", ['exception' => $e]);
            }
        }

        $this->info("Done. Sent: {$sent}, Skipped: {$skipped}.");
        return self::SUCCESS;
    }

    /**
     * Resolve the school's white-label branding into a flat, view-friendly
     * palette for the email header/accents. Falls back to the school's own
     * uploaded logo when no branding logo override is set, and to safe brand
     * defaults when nothing is configured.
     *
     * @return array<string, string|null>
     */
    protected function brandFor(School $school): array
    {
        try {
            $brand = app(\App\Services\BrandingService::class)->resolveCached($school);
        } catch (\Throwable $e) {
            $brand = [];
        }

        $colors = $brand['colors'] ?? [];

        return [
            'app_name'     => $brand['app_name'] ?? $school->name,
            'logo_url'     => $brand['logo_url'] ?? $school->logo_url,
            'primary'      => $colors['primary']     ?? '#1A365D',
            'primary_dark' => $colors['primaryDark'] ?? '#12283F',
            'on_primary'   => $colors['onPrimary']   ?? '#FFFFFF',
            'accent'       => $colors['accent']      ?? '#F37021',
        ];
    }

    /**
     * True when the current time (in the school's timezone) is within the hour
     * the school chose for its daily summary. The scheduler runs this command
     * hourly; each school fires on its own configured hour.
     */
    protected function isDueNow(School $school): bool
    {
        $tz   = $school->timezone ?: config('app.timezone', 'UTC');
        $time = $school->daily_summary_time ?: '08:00';

        try {
            $targetHour = (int) Carbon::parse($time)->format('H');
        } catch (\Throwable $e) {
            $targetHour = 8;
        }

        return (int) Carbon::now($tz)->format('H') === $targetHour;
    }

    /**
     * Collect the summary recipients: the school's main email plus every
     * active school-admin account, de-duplicated.
     *
     * @return array<int, string>
     */
    protected function recipientsFor(School $school): array
    {
        $emails = [];

        if (!empty($school->email)) {
            $emails[] = $school->email;
        }

        $adminEmails = User::where('school_id', $school->id)
            ->where('user_type', 'school_admin')
            ->whereNotNull('email')
            ->pluck('email')
            ->toArray();

        $emails = array_merge($emails, $adminEmails);

        return array_values(array_unique(array_filter($emails, fn ($e) => filter_var($e, FILTER_VALIDATE_EMAIL))));
    }
}
