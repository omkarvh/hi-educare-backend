<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\School;
use App\Models\StudentFeeItem;
use App\Models\NotificationType;
use App\Notifications\FeeDueNotification;
use Carbon\Carbon;

class SendFeeDueReminders extends Command
{
    protected $signature = 'fees:send-reminders';
    protected $description = 'Send monthly fee due notifications to parents';

    public function handle()
    {
        $this->info('Starting Fee Due Reminders...');

        // 1. Get Schools that are active
        $schools = School::where('status', 'active')->get();

        foreach ($schools as $school) {
            // 2. Check if this school has enabled 'fee_reminder_due'
            $type = NotificationType::where('name', 'fee_reminder_due')->where('is_active', true)->first();

            if (!$type) {
                continue; // Feature disabled by Superadmin
            }

            $settings = $school->notificationSettings()->where('notification_type_id', $type->id)->first();

            if (!$settings || (!$settings->send_email && !$settings->send_sms && !$settings->send_whatsapp)) {
                continue; // School hasn't enabled this notification
            }

            // 3. Find Unpaid Fees Due This Month (or past due)
            // Logic: Get items due before the end of this month that are not paid
            $endOfMonth = Carbon::now()->endOfMonth();

            $dueItems = StudentFeeItem::where('school_id', $school->id)
                ->whereIn('status', ['unpaid', 'partial'])
                ->where('due_date', '<=', $endOfMonth)
                ->with(['studentFee.student.parent.user']) // Eager load
                ->get()
                ->groupBy('student_fee_id'); // Group by student invoice to avoid spamming

            foreach ($dueItems as $studentFeeId => $items) {
                $studentFee = $items->first()->studentFee;
                $student = $studentFee->student;

                // Calculate total due for this invoice
                $totalDue = $items->sum('due_amount');

                // Notify Parent
                if ($student->parent && $student->parent->user) {
                    $student->parent->user->notify(new FeeDueNotification($student, $totalDue, $school));
                    $this->info("Sent reminder for Student: {$student->first_name}");
                }
            }
        }

        $this->info('Fee Reminders Completed.');
    }
}
