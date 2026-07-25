<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Models\LiveClass;
use App\Models\Student;
use App\Models\AcademicSession;
use App\Notifications\LiveClassReminderNotification;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Cache;

class SendLiveClassReminder implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        // Find live classes starting in 25 to 35 minutes
        $classes = LiveClass::where('status', 'scheduled')
            ->whereBetween('start_time', [now()->addMinutes(25), now()->addMinutes(35)])
            ->get();

        foreach ($classes as $class) {
            $cacheKey = "live_class_reminder_sent_{$class->id}";
            if (Cache::has($cacheKey)) {
                continue;
            }

            $currentSession = AcademicSession::where('school_id', $class->school_id)
                ->where('is_current', true)
                ->first();

            if (!$currentSession) {
                continue;
            }

            // Fetch active students in class and section for current session
            $students = Student::where('status', 'active')
                ->whereHas('sessions', function ($query) use ($class, $currentSession) {
                    $query->where('school_class_id', $class->school_class_id)
                          ->where('section_id', $class->section_id)
                          ->where('academic_session_id', $currentSession->id);
                })
                ->with(['parent.user', 'user'])
                ->get();

            Log::info("Sending Live Class Reminder for Class ID: {$class->id}. Found {$students->count()} students.");

            foreach ($students as $student) {
                $notifiable = null;
                if ($student->parent && $student->parent->user) {
                    $notifiable = $student->parent->user;
                } elseif ($student->user) {
                    $notifiable = $student->user;
                }

                if ($notifiable) {
                    $notifiable->notify(new LiveClassReminderNotification($class, $student));
                }
            }

            // Mark as sent
            Cache::put($cacheKey, true, now()->addHours(2));
        }
    }
}
