<?php

declare(strict_types=1);

namespace App\Services\LessonPlan;

use App\Models\DepartmentHead;
use App\Models\LessonPlan;
use App\Models\LessonPlanSetting;
use App\Models\Staff;
use App\Models\User;
use App\Notifications\LessonPlanStatusNotification;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use RuntimeException;

/**
 * Single source of truth for the lesson-plan approval state machine.
 *
 *   draft ─submit─► pending_hod ─approve─► pending_principal ─approve─► approved
 *     ▲                  │ return                  │ reject
 *     └── rejected ◄──────┴─────────────────────────┘   (resubmit → back into the chain)
 *
 * Every transition updates status + timestamps, appends an immutable
 * lesson_plan_reviews row, attaches any per-section reviewer comments, and
 * notifies the next actor. Controllers never mutate status directly.
 */
class LessonPlanWorkflow
{
    public const SECTIONS = ['objectives', 'methods', 'aids', 'homework', 'topic', 'general'];

    /**
     * Teacher submits a draft/returned plan into the chain. Routes to the HOD
     * step only when the school enables it and the teacher's department maps to
     * a different head; otherwise straight to the principal.
     */
    public function submit(LessonPlan $plan, ?Staff $actor): void
    {
        if (!in_array($plan->status, ['draft', 'rejected'], true)) {
            throw new RuntimeException('Only draft or returned plans can be submitted.');
        }
        if (!$plan->topics()->exists() || blank($plan->learning_objectives)) {
            throw new RuntimeException('Add learning objectives and at least one topic before submitting.');
        }

        $isResubmit = $plan->status === 'rejected';
        $from = $plan->status;
        [$to, $hodId] = $this->resolveSubmissionRoute($plan);

        DB::transaction(function () use ($plan, $from, $to, $hodId, $isResubmit, $actor) {
            if ($isResubmit) {
                $plan->increment('revision_count');
                // The teacher has addressed prior feedback by resubmitting.
                $plan->comments()->where('is_resolved', false)->update(['is_resolved' => true]);
            }
            $plan->update(['status' => $to, 'submitted_at' => now(), 'hod_id' => $hodId]);

            $this->recordReview($plan, $actor, 'teacher', $isResubmit ? 'resubmit' : 'submit', $from, $to);
        });

        $this->notify(
            $plan,
            $to === 'pending_hod' ? 'submitted_hod' : 'submitted_principal',
            $to === 'pending_hod' ? $this->hodRecipients($plan) : $this->principalRecipients($plan)
        );
    }

    /** HOD approves → forwards to the principal. */
    public function hodApprove(LessonPlan $plan, ?Staff $actor, ?string $comment = null): void
    {
        $this->assertStatus($plan, 'pending_hod');

        DB::transaction(function () use ($plan, $actor, $comment) {
            $plan->update(['status' => 'pending_principal', 'hod_action_at' => now()]);
            $this->recordReview($plan, $actor, 'hod', 'approve', 'pending_hod', 'pending_principal', $comment);
        });

        $this->notify($plan, 'hod_approved', $this->principalRecipients($plan));
    }

    /** HOD returns the plan to the teacher with comments. */
    public function hodReturn(LessonPlan $plan, ?Staff $actor, string $comment, array $sectionComments = []): void
    {
        $this->assertStatus($plan, 'pending_hod');

        DB::transaction(function () use ($plan, $actor, $comment, $sectionComments) {
            $plan->update(['status' => 'rejected', 'hod_action_at' => now()]);
            $this->attachComments($plan, $actor, $sectionComments);
            $this->recordReview($plan, $actor, 'hod', 'return', 'pending_hod', 'rejected', $comment);
        });

        $this->notify($plan, 'returned', $this->teacherRecipients($plan));
    }

    /** Principal/admin final approval. */
    public function approve(LessonPlan $plan, ?Staff $actor, ?string $comment = null): void
    {
        $this->assertStatus($plan, 'pending_principal');

        DB::transaction(function () use ($plan, $actor, $comment) {
            $plan->update([
                'status'      => 'approved',
                'approved_by' => optional($actor)->id,
                'approved_at' => now(),
            ]);
            $this->recordReview($plan, $actor, 'principal', 'approve', 'pending_principal', 'approved', $comment);
        });

        $this->notify($plan, 'approved', $this->teacherRecipients($plan));
    }

    /** Principal/admin rejects → back to the teacher with comments. */
    public function reject(LessonPlan $plan, ?Staff $actor, string $comment, array $sectionComments = []): void
    {
        $this->assertStatus($plan, 'pending_principal');

        DB::transaction(function () use ($plan, $actor, $comment, $sectionComments) {
            $plan->update(['status' => 'rejected']);
            $this->attachComments($plan, $actor, $sectionComments);
            $this->recordReview($plan, $actor, 'principal', 'reject', 'pending_principal', 'rejected', $comment);
        });

        $this->notify($plan, 'rejected', $this->teacherRecipients($plan));
    }

    // ---- routing & helpers ---------------------------------------------------

    /** Decide next status + HOD on submission (see class doc). */
    public function resolveSubmissionRoute(LessonPlan $plan): array
    {
        $settings = LessonPlanSetting::where('school_id', $plan->school_id)->first();

        if ($settings && $settings->hod_step_enabled) {
            $department = optional($plan->staff)->department;
            if ($department) {
                $head = DepartmentHead::where('department', $department)->first();
                if ($head && (int) $head->head_staff_id !== (int) $plan->staff_id) {
                    return ['pending_hod', (int) $head->head_staff_id];
                }
            }
        }

        return ['pending_principal', null];
    }

    private function assertStatus(LessonPlan $plan, string $expected): void
    {
        if ($plan->status !== $expected) {
            throw new RuntimeException("This action is not allowed for a plan that is '{$plan->status}'.");
        }
    }

    private function recordReview(LessonPlan $plan, ?Staff $actor, string $role, string $action, string $from, string $to, ?string $comment = null): void
    {
        $plan->reviews()->create([
            'school_id'       => $plan->school_id,
            'actor_staff_id'  => optional($actor)->id,
            'actor_role'      => $role,
            'action'          => $action,
            'from_status'     => $from,
            'to_status'       => $to,
            'revision_number' => (int) $plan->revision_count,
            'comment'         => $comment ?: null,
        ]);
    }

    private function attachComments(LessonPlan $plan, ?Staff $actor, array $sectionComments): void
    {
        foreach ($sectionComments as $section => $text) {
            $text = trim((string) $text);
            if ($text === '' || !in_array($section, self::SECTIONS, true)) {
                continue;
            }
            $plan->comments()->create([
                'school_id'         => $plan->school_id,
                'section'           => $section,
                'reviewer_staff_id' => optional($actor)->id,
                'comment'           => $text,
                'is_resolved'       => false,
            ]);
        }
    }

    // ---- recipients ----------------------------------------------------------

    private function teacherRecipients(LessonPlan $plan)
    {
        $user = optional($plan->staff)->user;
        return $user ? collect([$user]) : collect();
    }

    private function hodRecipients(LessonPlan $plan)
    {
        $user = optional($plan->hod)->user;
        return $user ? collect([$user]) : collect();
    }

    private function principalRecipients(LessonPlan $plan)
    {
        return User::where('school_id', $plan->school_id)
            ->permission('lesson_plan.approve')
            ->get();
    }

    private function notify(LessonPlan $plan, string $event, $recipients): void
    {
        if ($recipients->isEmpty()) {
            return;
        }
        Notification::send($recipients, new LessonPlanStatusNotification($plan, $event));
    }
}
