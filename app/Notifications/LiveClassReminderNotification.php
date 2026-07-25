<?php

declare(strict_types=1);

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use App\Channels\SmsChannel;
use App\Channels\WhatsAppChannel;
use App\Channels\FcmChannel;
use App\Models\LiveClass;
use App\Models\Student;

class LiveClassReminderNotification extends Notification implements ShouldQueue
{
    use Queueable, \App\Traits\AppliesSchoolSmtp, \App\Traits\RendersNotificationTemplates;

    public $liveClass;
    public $student;
    public $school;
    public $settings;

    /**
     * Create a new notification instance.
     */
    public function __construct(LiveClass $liveClass, Student $student)
    {
        $this->liveClass = $liveClass;
        $this->student = $student;
        $this->school = $liveClass->school;

        // Per-type matrix toggles for 'live_class_start' (may be null if the
        // school has never saved notification settings).
        $this->settings = $this->school->notificationSettings()
            ->whereHas('type', fn($q) => $q->where('name', 'live_class_start'))
            ->first();
    }

    /**
     * Get the notification's delivery channels.
     *
     * When the school has saved a per-type settings row, its matrix toggles are
     * authoritative; with no row yet we preserve the legacy behaviour (every
     * globally-enabled channel) so existing reminders never silently stop.
     */
    public function via($notifiable)
    {
        $s = $this->settings;
        $channels = [];

        if ((!$s || $s->send_email) && $this->school->canSendEmail()) {
            $channels[] = 'mail';
        }

        if ((!$s || $s->send_sms) && $this->school->canSendSms()) {
            $channels[] = SmsChannel::class;
        }

        if ((!$s || $s->send_whatsapp) && $this->school->whatsapp_enabled) {
            $channels[] = WhatsAppChannel::class;
        }

        if ((!$s || $s->send_push) && $this->school->fcm_enabled) {
            $channels[] = FcmChannel::class;
        }

        return $channels;
    }

    protected function notificationTypeName(): string
    {
        return 'live_class_start';
    }

    protected function templateData(): array
    {
        return [
            'student_name'      => $this->student->first_name,
            'subject'           => $this->liveClass->subject->name ?? 'Subject',
            'topic'             => $this->liveClass->title,
            'time'              => $this->liveClass->start_time->format('h:i A'),
            'meeting_link'      => $this->liveClass->meeting_link,
            'class'             => $this->liveClass->schoolClass->name ?? '',
            'section'           => $this->liveClass->section->name ?? '',
            'school_name'       => $this->school->name,
            'school_short_name' => $this->school->short_name,
        ];
    }

    /**
     * Get the mail representation of the notification.
     */
    public function toMail($notifiable)
    {
        $this->applySchoolSmtp($this->school);

        // Superadmin-editable email template (platform default) takes over when active.
        if ($templated = $this->templatedMailMessage()) {
            return $templated;
        }
        $subject = $this->liveClass->subject->name ?? 'Subject';

        return (new MailMessage)
            ->subject('Live Class Reminder: ' . $this->liveClass->title)
            ->greeting('Hello ' . $this->student->first_name . ',')
            ->line('This is a reminder that your live class is starting in 30 minutes.')
            ->line("**Class:** " . $this->liveClass->title)
            ->line("**Subject:** " . $subject)
            ->line("**Start Time:** " . $this->liveClass->start_time->format('h:i A'))
            ->action('Join Class', $this->liveClass->meeting_link)
            ->line('See you in class!');
    }

    /**
     * Get the SMS representation.
     */
    public function toSms($notifiable)
    {
        if ($t = $this->renderTemplate('sms')) {
            return ['to' => $this->student->father_phone, 'message' => $t->body, 'dlt_template_id' => $t->dltTemplateId(), 'school' => $this->school];
        }

        $subject = $this->liveClass->subject->name ?? 'Sub';
        $time = $this->liveClass->start_time->format('h:i A');
        $msg = "Reminder: Live class for {$subject} is starting at {$time}. Join link: {$this->liveClass->meeting_link}";

        return [
            'to' => $this->student->father_phone,
            'message' => $msg
        ];
    }

    /**
     * Get the WhatsApp representation.
     */
    public function toWhatsApp($notifiable)
    {
        if ($t = $this->renderTemplate('whatsapp')) {
            return ['school' => $this->school, 'to' => $this->student->father_phone, 'message' => $t->body];
        }

        $subject = $this->liveClass->subject->name ?? 'Subject';
        $time = $this->liveClass->start_time->format('h:i A');

        $msg = "⏰ *Live Class Reminder*\n\n"
            . "Dear Student/Parent,\n"
            . "This is a reminder that live class is starting soon for *{$this->student->first_name}*.\n\n"
            . "📖 *Subject:* {$subject}\n"
            . "📝 *Topic:* {$this->liveClass->title}\n"
            . "⏰ *Time:* {$time}\n\n"
            . "🔗 *Join Class Link:* {$this->liveClass->meeting_link}\n\n"
            . "- {$this->school->name}";

        return [
            'school' => $this->school,
            'to' => $this->student->father_phone,
            'message' => $msg
        ];
    }

    /**
     * Get the FCM representation.
     */
    public function toFcm($notifiable)
    {
        if ($t = $this->renderTemplate('push')) {
            return [
                'school' => $this->school,
                'title' => $t->subject ?: '⏰ Live Class Starting Soon',
                'body' => $t->body,
                'data' => [
                    'type' => 'live_class_reminder',
                    'live_class_id' => (string) $this->liveClass->id,
                    'student_id' => (string) $this->student->id
                ]
            ];
        }

        $subject = $this->liveClass->subject->name ?? 'Subject';
        $time = $this->liveClass->start_time->format('h:i A');

        return [
            'school' => $this->school,
            'title' => "⏰ Live Class Starting Soon",
            'body' => "{$subject} live class starting at {$time}.",
            'data' => [
                'type' => 'live_class_reminder',
                'live_class_id' => (string) $this->liveClass->id,
                'student_id' => (string) $this->student->id
            ]
        ];
    }
}
