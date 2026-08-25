<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Certificate;
use App\Models\EngagementGreetingRun;
use App\Models\EngagementSetting;
use App\Models\School;
use App\Models\Student;
use App\Notifications\StudentBirthdayNotification;
use App\Services\Engagement\EngagementGreetingService;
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
    public function handle(EngagementGreetingService $greetings)
    {
        // 1. Get all active schools
        $schools = School::where('status', 'active')->get();

        $totalSent = 0;

        foreach ($schools as $school) {
            // Resolve the date in the SCHOOL's timezone — never the server's.
            // Using Carbon::today() (server tz) is the same class of bug that made
            // the daily account summary report all-zeros at 02:00 UTC.
            $tz = $school->timezone ?: config('app.timezone', 'UTC');
            $today = Carbon::today($tz);

            // 2. Check if 'student_birthday' notifications are enabled for this school
            $settings = $school->notificationSettings()
                ->whereHas('type', fn($q) => $q->where('name', 'student_birthday'))
                ->first();

            if (!$settings || (!$settings->send_email && !$settings->send_sms && !$settings->send_whatsapp && !$settings->send_push)) {
                continue;
            }

            // 3. Find active students whose birthday is today (in the school tz)
            $students = Student::where('school_id', $school->id)
                ->where('status', 'active')
                ->whereMonth('date_of_birth', $today->month)
                ->whereDay('date_of_birth', $today->day)
                ->get();

            if ($students->isEmpty()) {
                continue;
            }

            // 4. Engagement card design (optional) — a birthday_card design the
            //    school picked in Engagement → Auto-send Settings.
            $engSetting = EngagementSetting::where('school_id', $school->id)->first();
            $cardDesign = ($engSetting && $engSetting->birthday_students_enabled && $engSetting->birthday_student_certificate_id)
                ? Certificate::where('school_id', $school->id)
                    ->where('id', $engSetting->birthday_student_certificate_id)
                    ->where('category', 'birthday_card')
                    ->first()
                : null;

            $channels = $this->enabledChannels($settings);

            $this->info("School: {$school->name} - Found " . $students->count() . " birthday(s)" . ($cardDesign ? ' [card on]' : ''));

            foreach ($students as $student) {
                // Idempotency: at most one greeting per student per day. A prior
                // successful send is never repeated even if the cron double-fires.
                $run = EngagementGreetingRun::firstOrCreate(
                    [
                        'school_id'    => $school->id,
                        'kind'         => EngagementGreetingRun::KIND_BIRTHDAY,
                        'subject_type' => 'student',
                        'subject_id'   => $student->id,
                        'run_date'     => $today->toDateString(),
                    ],
                    ['status' => 'pending']
                );

                if (!$run->wasRecentlyCreated && $run->status === 'sent') {
                    continue; // already greeted today
                }

                $cardUrl = $cardPath = null;
                if ($cardDesign) {
                    $card = $greetings->renderAndStore(
                        $cardDesign,
                        $greetings->studentBirthdayPlaceholders($student),
                        $school,
                        'birthday_card',
                        $student->id
                    );
                    if ($card) {
                        $cardUrl = $card['url'];
                        $cardPath = $card['path'];
                        $run->generated_document_id = $card['doc']->id;
                    }
                }

                try {
                    $student->notify(new StudentBirthdayNotification($student, $cardUrl, $cardPath));
                    $run->status = 'sent';
                    $run->channels_sent = $channels;
                    $run->error = null;
                    $run->save();
                    $totalSent++;
                } catch (\Throwable $e) {
                    Log::error("Failed to send birthday notification for Student ID {$student->id}: " . $e->getMessage());
                    $this->error("Failed for Student ID {$student->id}");
                    $run->status = 'failed';
                    $run->error = $e->getMessage();
                    $run->save();
                }
            }
        }

        $this->info("Successfully dispatched {$totalSent} birthday notification(s).");
        return Command::SUCCESS;
    }

    /** The channels enabled for this school's birthday notifications. */
    private function enabledChannels($settings): array
    {
        return array_values(array_filter([
            $settings->send_email ? 'email' : null,
            $settings->send_sms ? 'sms' : null,
            $settings->send_whatsapp ? 'whatsapp' : null,
            $settings->send_push ? 'push' : null,
        ]));
    }
}
