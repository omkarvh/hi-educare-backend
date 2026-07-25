<?php

namespace App\Console\Commands;

use App\Models\Lead\LeadActivity;
use App\Models\NotificationType;
use App\Models\School;
use App\Models\Staff;
use App\Notifications\AdmissionFollowUpReminderNotification;
use Illuminate\Console\Command;

/**
 * Daily digest to lead owners of their due / overdue admission follow-up tasks.
 * Opt-in + wallet-aware: does nothing unless the school has enabled the
 * `admission_followup_due` notification (mirrors SendFeeDueReminders).
 */
class SendAdmissionFollowUpReminders extends Command
{
    protected $signature = 'leads:send-followup-reminders';
    protected $description = 'Remind lead owners about admission follow-up tasks due today or overdue';

    public function handle()
    {
        $this->info('Starting admission follow-up reminders...');

        $type = NotificationType::where('name', 'admission_followup_due')->where('is_active', true)->first();
        if (!$type) {
            $this->warn('Notification type "admission_followup_due" is not active — nothing to do.');
            return self::SUCCESS;
        }

        $endOfToday = now()->endOfDay();

        foreach (School::where('status', 'active')->get() as $school) {
            $settings = $school->notificationSettings()->where('notification_type_id', $type->id)->first();
            if (!$settings || (!$settings->send_email && !$settings->send_sms && !$settings->send_whatsapp && !$settings->send_push)) {
                continue; // School hasn't enabled this reminder.
            }

            // Open follow-up tasks (due, not done) on non-converted leads for this school.
            $tasks = LeadActivity::withoutGlobalScopes()
                ->where('school_id', $school->id)
                ->whereNotNull('due_at')->whereNull('completed_at')
                ->where('due_at', '<=', $endOfToday)
                ->whereHas('enquiry', fn ($q) => $q->withoutGlobalScopes()->whereNull('converted_student_id'))
                ->with(['enquiry'])
                ->get()
                ->filter(fn ($t) => $t->enquiry && $t->enquiry->assigned_to)
                ->groupBy(fn ($t) => $t->enquiry->assigned_to);

            foreach ($tasks as $staffId => $group) {
                $staff = Staff::withoutGlobalScopes()->with('user')->find($staffId);
                if (!$staff || !$staff->user) {
                    continue;
                }

                $overdue = $group->filter(fn ($t) => $t->due_at->lt(now()->startOfDay()))->count();

                $staff->user->notify(new AdmissionFollowUpReminderNotification(
                    $staff, $group->count(), $overdue, $school
                ));
                $this->info("Reminder queued for {$staff->user->name}: {$group->count()} task(s).");
            }
        }

        $this->info('Admission follow-up reminders completed.');
        return self::SUCCESS;
    }
}
