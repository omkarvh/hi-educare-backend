<?php

declare(strict_types=1);

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\School;
use App\Models\Staff;
use App\Notifications\StaffBirthdayNotification;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class SendStaffBirthdayNotifications extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'staff:send-birthday-notifications';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = "Find staff members with birthdays today and send notifications based on school settings.";

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $today = Carbon::today();
        $this->info("Checking for staff birthdays for: " . $today->format('M d'));

        // 1. Get all active schools
        $schools = School::where('status', 'active')->get();

        $totalSent = 0;

        foreach ($schools as $school) {
            // 2. Check if 'staff_birthday' notifications are enabled for this school
            $settings = $school->notificationSettings()
                ->whereHas('type', fn($q) => $q->where('name', 'staff_birthday'))
                ->first();

            if (!$settings || (!$settings->send_email && !$settings->send_sms && !$settings->send_whatsapp && !$settings->send_push)) {
                continue;
            }

            // 3. Find active staff with date_of_birth matching today's month and day
            $staffMembers = Staff::where('school_id', $school->id)
                ->where('status', 'active')
                ->whereNotNull('date_of_birth')
                ->whereMonth('date_of_birth', $today->month)
                ->whereDay('date_of_birth', $today->day)
                ->get();

            if ($staffMembers->isEmpty()) {
                continue;
            }

            $this->info("School: {$school->name} - Found " . $staffMembers->count() . " staff birthday(s).");

            foreach ($staffMembers as $staff) {
                try {
                    $staff->notify(new StaffBirthdayNotification($staff));
                    $totalSent++;
                } catch (\Exception $e) {
                    Log::error("Failed to send birthday notification for Staff ID {$staff->id}: " . $e->getMessage());
                    $this->error("Failed for Staff ID {$staff->id}");
                }
            }
        }

        $this->info("Successfully dispatched {$totalSent} staff birthday notification(s).");
        return Command::SUCCESS;
    }
}
