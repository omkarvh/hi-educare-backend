<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\School;
use App\Models\Student;
use App\Notifications\StudentBirthdayNotification;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class SendBirthdayNotifications extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'student:send-birthday-notifications';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = "Find students with birthdays today and send notifications to parents based on school settings.";

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $today = Carbon::today();
        $this->info("Checking for student birthdays for: " . $today->format('M d'));

        // 1. Get all active schools
        $schools = School::where('status', 'active')->get();

        $totalSent = 0;

        foreach ($schools as $school) {
            // 2. Check if 'student_birthday' notifications are enabled for this school
            $settings = $school->notificationSettings()
                ->whereHas('type', fn($q) => $q->where('name', 'student_birthday'))
                ->first();

            if (!$settings || (!$settings->send_email && !$settings->send_sms && !$settings->send_whatsapp)) {
                continue;
            }

            // 3. Find active students with birth_date matching today's month and day
            $students = Student::where('school_id', $school->id)
                ->where('status', 'active')
                ->whereMonth('date_of_birth', $today->month)
                ->whereDay('date_of_birth', $today->day)
                ->get();

            if ($students->isEmpty()) {
                continue;
            }

            $this->info("School: {$school->name} - Found " . $students->count() . " birthday(s).");

            foreach ($students as $student) {
                try {
                    $student->notify(new StudentBirthdayNotification($student));
                    $totalSent++;
                } catch (\Exception $e) {
                    Log::error("Failed to send birthday notification for Student ID {$student->id}: " . $e->getMessage());
                    $this->error("Failed for Student ID {$student->id}");
                }
            }
        }

        $this->info("Successfully dispatched {$totalSent} birthday notification(s).");
        return Command::SUCCESS;
    }
}
