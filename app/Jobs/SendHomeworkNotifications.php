<?php

namespace App\Jobs;

use App\Models\Homework;
use App\Models\Student;
use App\Models\AcademicSession;
use App\Notifications\HomeworkAssignedNotification;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class SendHomeworkNotifications implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    protected $homework;

    public function __construct(Homework $homework)
    {
        $this->homework = $homework;
    }

    public function handle()
    {
        $homework = $this->homework;
        $currentSession = AcademicSession::where('school_id', $homework->school_id)
            ->where('is_current', true)
            ->first();

        if (!$currentSession) return;

        // Find active students in this class and section for the current session
        $students = Student::where('status', 'active')
            ->whereHas('sessions', function ($query) use ($homework, $currentSession) {
                $query->where('school_class_id', $homework->school_class_id)
                      ->where('section_id', $homework->section_id)
                      ->where('academic_session_id', $currentSession->id);
            })
            ->with(['parent.user', 'user']) // Eager load notifiables
            ->get();

        Log::info("Sending Homework Notifications for ID: {$homework->id}. Found {$students->count()} students.");

        foreach ($students as $student) {
            // Priority: Notify Parent User first, fallback to Student User, fallback to just SMS to phone
            $notifiable = null;

            if ($student->parent && $student->parent->user) {
                $notifiable = $student->parent->user;
            } elseif ($student->user) {
                $notifiable = $student->user;
            }

            // If we have a user account (Email/App), send notification
            if ($notifiable) {
                $notifiable->notify(new HomeworkAssignedNotification($homework, $student));
            }
        }
    }
}