<?php

namespace App\Notifications;

use App\Channels\FcmChannel;
use App\Channels\SmsChannel;
use App\Channels\WhatsAppChannel;
use App\Models\School;
use App\Models\Staff;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Weekly nudge to a teacher who hasn't yet submitted their lesson plan(s) for the
 * coming week. Sent to the teacher's User; SMS/WhatsApp meter the Communication
 * Wallet (the staff phone is the recipient), email/push are free. All channels are
 * school-toggled in Settings → Notifications (no settings row = sends nothing).
 *
 * Mirrors {@see PtmScheduledNotification}.
 */
class LessonPlanReminderNotification extends Notification implements ShouldQueue
{
    use Queueable, \App\Traits\AppliesSchoolSmtp, \App\Traits\RendersNotificationTemplates;

    public School $school;
    public Staff $teacher;
    /** @var array{week_range:string,pending_count:int,deadline_day:string,deadline_time:string,portal_link:string} */
    public array $ctx;
    public $settings;

    public function __construct(School $school, Staff $teacher, array $ctx)
    {
        $this->school = $school;
        $this->teacher = $teacher;
        $this->ctx = $ctx;

        $this->settings = $this->school->notificationSettings()
            ->whereHas('type', fn ($q) => $q->where('name', 'lesson_plan_reminder'))
            ->first();
    }

    public function via($notifiable): array
    {
        if (!$this->settings) {
            return [];
        }

        $channels = [];
        if ($this->settings->send_email && $this->school->canSendEmail()) {
            $channels[] = 'mail';
        }
        if ($this->settings->send_sms && $this->school->canSendSms()) {
            $channels[] = SmsChannel::class;
        }
        if ($this->settings->send_whatsapp && $this->school->whatsapp_enabled) {
            $channels[] = WhatsAppChannel::class;
        }
        if ($this->settings->send_push && $this->school->fcm_enabled) {
            $channels[] = FcmChannel::class;
        }

        return $channels;
    }

    protected function notificationTypeName(): string
    {
        return 'lesson_plan_reminder';
    }

    protected function templateData(): array
    {
        return [
            'teacher_name'      => optional($this->teacher->user)->name ?? 'Teacher',
            'week_range'        => $this->ctx['week_range'],
            'pending_count'     => (string) $this->ctx['pending_count'],
            'deadline_day'      => ucfirst($this->ctx['deadline_day']),
            'deadline_time'     => $this->ctx['deadline_time'],
            'school_name'       => $this->school->name,
            'school_short_name' => $this->school->short_name,
            'portal_link'       => $this->ctx['portal_link'],
        ];
    }

    public function toMail($notifiable): MailMessage
    {
        $this->applySchoolSmtp($this->school);

        // Superadmin-editable email template (platform default) takes over when active.
        if ($templated = $this->templatedMailMessage()) {
            return $templated;
        }

        return (new MailMessage)
            ->subject("Lesson plans due for {$this->ctx['week_range']}")
            ->greeting('Hello ' . (optional($this->teacher->user)->name ?? 'Teacher') . ',')
            ->line("This is a reminder to submit your lesson plan(s) for **{$this->ctx['week_range']}**.")
            ->line("You have **{$this->ctx['pending_count']}** plan(s) still to submit.")
            ->line("Please submit by {$this->templateData()['deadline_day']}, {$this->ctx['deadline_time']}.")
            ->action('Open Lesson Planner', $this->ctx['portal_link'])
            ->line("- {$this->school->name}");
    }

    public function toSms($notifiable): array
    {
        $phone = $this->teacher->phone;

        if ($t = $this->renderTemplate('sms')) {
            return ['to' => $phone, 'message' => $t->body, 'dlt_template_id' => $t->dltTemplateId(), 'school' => $this->school];
        }

        $msg = "Reminder: submit your lesson plan(s) for {$this->ctx['week_range']} "
            . "({$this->ctx['pending_count']} pending) by " . ucfirst($this->ctx['deadline_day'])
            . " {$this->ctx['deadline_time']}. - {$this->school->short_name}";

        return ['to' => $phone, 'message' => $msg, 'school' => $this->school];
    }

    public function toWhatsApp($notifiable): array
    {
        $phone = $this->teacher->phone;

        if ($t = $this->renderTemplate('whatsapp')) {
            return ['school' => $this->school, 'to' => $phone, 'message' => $t->body];
        }

        $msg = "📝 *Lesson Plan Reminder*\n\n"
            . "Hello " . (optional($this->teacher->user)->name ?? 'Teacher') . ",\n"
            . "Please submit your lesson plan(s) for *{$this->ctx['week_range']}*.\n\n"
            . "📋 *Pending:* {$this->ctx['pending_count']}\n"
            . "⏰ *Deadline:* " . ucfirst($this->ctx['deadline_day']) . " {$this->ctx['deadline_time']}\n\n"
            . "Open the planner: {$this->ctx['portal_link']}\n- {$this->school->name}";

        return ['school' => $this->school, 'to' => $phone, 'message' => $msg];
    }

    public function toFcm($notifiable): array
    {
        if ($t = $this->renderTemplate('push')) {
            return [
                'school' => $this->school,
                'title'  => $t->subject ?: '📝 Lesson Plan Reminder',
                'body'   => $t->body,
                'data'   => $this->fcmData(),
            ];
        }

        return [
            'school' => $this->school,
            'title'  => '📝 Lesson Plan Reminder',
            'body'   => "Submit your lesson plan(s) for {$this->ctx['week_range']} ({$this->ctx['pending_count']} pending).",
            'data'   => $this->fcmData(),
        ];
    }

    private function fcmData(): array
    {
        return [
            'type'      => 'lesson_plan_reminder',
            'staff_id'  => (string) $this->teacher->id,
            'click_url' => $this->ctx['portal_link'],
        ];
    }
}
