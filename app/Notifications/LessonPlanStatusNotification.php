<?php

namespace App\Notifications;

use App\Models\LessonPlan;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;

/**
 * In-app (database) notification for lesson-plan workflow transitions. Sent to
 * the *next actor*: HOD/principal on submission, principal on HOD approval, the
 * teacher on return/approve/reject.
 *
 * Phase 2 deliberately uses the database channel only. The multi-channel
 * (WhatsApp/SMS/push/email) registration lands in Phase 3 alongside the weekly
 * reminder type, so schools can toggle it in Settings → Notifications.
 */
class LessonPlanStatusNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public LessonPlan $plan,
        public string $event,
    ) {}

    public function via($notifiable): array
    {
        return ['database'];
    }

    public function toArray($notifiable): array
    {
        $planLabel = $this->plan->title;
        $teacher = optional(optional($this->plan->staff)->user)->name ?? 'A teacher';

        [$title, $message, $route] = match ($this->event) {
            'submitted_hod' => [
                'Lesson plan awaiting your review',
                "{$teacher} submitted “{$planLabel}” for your approval.",
                'school.lesson-plans.review.show',
            ],
            'submitted_principal' => [
                'Lesson plan awaiting approval',
                "{$teacher} submitted “{$planLabel}” for approval.",
                'school.lesson-plans.approvals.show',
            ],
            'hod_approved' => [
                'Lesson plan forwarded for approval',
                "“{$planLabel}” was approved by the HOD and now awaits your final approval.",
                'school.lesson-plans.approvals.show',
            ],
            'approved' => [
                'Lesson plan approved',
                "Your lesson plan “{$planLabel}” has been approved.",
                'school.lesson-plans.plans.show',
            ],
            'returned', 'rejected' => [
                'Lesson plan needs revision',
                "Your lesson plan “{$planLabel}” was returned with comments. Please revise and resubmit.",
                'school.lesson-plans.plans.show',
            ],
            default => ['Lesson plan update', "“{$planLabel}” was updated.", 'school.lesson-plans.plans.show'],
        };

        return [
            'title'   => $title,
            'message' => $message,
            'id'      => $this->plan->id,
            'type'    => 'lesson_plan',
            'url'     => route($route, $this->plan),
        ];
    }
}
