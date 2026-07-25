<?php

declare(strict_types=1);

namespace App\Listeners\Assessment;

use App\Events\Assessment\OccurrencePublished;
use App\Notifications\AssessmentResultPublished;
use App\Models\Student;
use Illuminate\Support\Facades\Log;

/**
 * On publish, notify each graded student's parent (or the student) that their
 * result is available. Opt-in & template-driven: the notification's via()
 * returns [] unless the school enabled the `assessment_result_published`
 * setting, so this is a no-op until a school turns it on.
 *
 * Defensive: notification failures must never break publishing.
 */
class NotifyResultsPublished
{
    public function handle(OccurrencePublished $event): void
    {
        $occurrence = $event->occurrence;

        try {
            $results = $occurrence->results()->get()->keyBy('student_id');
            if ($results->isEmpty()) {
                return;
            }

            $students = Student::whereIn('id', $results->keys())
                ->with(['parent.user', 'user'])
                ->get();

            foreach ($students as $student) {
                $notifiable = ($student->parent && $student->parent->user)
                    ? $student->parent->user
                    : $student->user;

                if (!$notifiable) {
                    continue;
                }

                $notifiable->notify(new AssessmentResultPublished(
                    $occurrence,
                    $student,
                    $results->get($student->id)
                ));
            }
        } catch (\Throwable $e) {
            Log::warning('Assessment: result-published notification failed', [
                'occurrence_id' => $occurrence->id,
                'error'         => $e->getMessage(),
            ]);
        }
    }
}
