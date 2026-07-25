<?php

namespace App\Jobs;

use App\Models\ReportCardSetup;
use App\Models\Student;
use App\Notifications\ExamResultPublishedNotification;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class SendExamResultNotifications implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    protected $reportCardSetup;

    public function __construct(ReportCardSetup $reportCardSetup)
    {
        $this->reportCardSetup = $reportCardSetup;
    }

    public function handle()
    {
        $setup = $this->reportCardSetup;

        // 1. Get all Exam IDs linked to this Report Card Setup
        $examIds = $setup->exams()->pluck('exams.id');

        if ($examIds->isEmpty()) return;

        // 2. Find Classes linked to these exams via ExamMarkDistributions or Schedules
        // This ensures we only notify students involved in these specific exams.
        $students = Student::where('status', 'active')
            ->whereHas('sessions', function ($query) use ($examIds) {
                // Filter students who belong to the classes associated with these exams
                $query->whereHas('schoolClass', function($q) use ($examIds) {
                     $q->whereHas('examMarkDistributions', function($emd) use ($examIds) {
                         $emd->whereIn('exam_id', $examIds);
                     });
                });
            })
            // Optimize: Eager load relationships needed for notifications
            ->with(['school.notificationSettings.type', 'parent.user']) 
            ->get();

        Log::info("Sending Exam Result Notifications for Setup ID: {$setup->id}. Found {$students->count()} students.");

        // 3. Send Notification to each student's parent
        foreach ($students as $student) {
            // Notify the parent user if exists, or the student directly if no parent account
            $notifiable = $student->parent && $student->parent->user ? $student->parent->user : null;

            if ($notifiable) {
                $notifiable->notify(new ExamResultPublishedNotification($student, $setup));
            }
        }
    }
}