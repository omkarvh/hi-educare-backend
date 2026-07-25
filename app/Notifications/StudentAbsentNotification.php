<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;
use Illuminate\Contracts\Queue\ShouldQueue; // Queued for performance
use Illuminate\Notifications\Messages\MailMessage;
use App\Channels\SmsChannel;
use App\Channels\WhatsAppChannel;
use App\Channels\FcmChannel;
use App\Models\StudentAttendance;

class StudentAbsentNotification extends Notification implements ShouldQueue
{
    use Queueable, \App\Traits\AppliesSchoolSmtp, \App\Traits\RendersNotificationTemplates;

    public $attendance;
    public $student;
    public $school;
    public $settings;

    /**
     * Create a new notification instance.
     */
    public function __construct(StudentAttendance $attendance)
    {
        $this->attendance = $attendance;
        $this->student = $attendance->student;
        $this->school = $attendance->student->school; // Access school via student

        // Fetch settings for 'student_absent'
        $this->settings = $this->school->notificationSettings()
            ->whereHas('type', fn($q) => $q->where('name', 'student_absent'))
            ->first();
    }

    /**
     * Get the notification's delivery channels.
     */
    public function via($notifiable)
    {
        $channels = [];

        // FALLBACK: no per-type settings row yet. Fall back to mail ONLY if the
        // school is actually allowed to send email — this used to add 'mail'
        // unconditionally, which pushed every school with no settings row (i.e.
        // most of them) onto the platform SMTP relay on every absence marked.
        if (!$this->settings) {
            if ($this->school?->canSendEmail()) {
                $channels[] = 'mail';
            }

            return $channels;
        }

        if ($this->settings->send_email && $this->school->canSendEmail()) $channels[] = 'mail';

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

    /**
     * Get the mail representation of the notification.
     */
    public function toMail($notifiable)
    {
        // Re-apply school-specific SMTP settings for background queue
        $this->applySchoolSmtp($this->school);

        // Superadmin-editable email template (platform default) takes over when active.
        if ($templated = $this->templatedMailMessage()) {
            return $templated;
        }

        $date = $this->attendance->attendance_date->format('d M, Y');

        return (new MailMessage)
            ->subject("Absent Notice: {$this->student->first_name} {$this->student->last_name}")
            ->greeting("Dear Parent/Guardian,")
            ->line("**Absent Notice:**")
            ->line("This is to inform you that **{$this->student->first_name}** was marked **ABSENT** today ({$date}).")
            ->line("If you are aware of this, please ignore this message. Otherwise, please contact the school office.")
            ->line("Thank you,")
            ->line($this->school->name);
    }

    /**
     * Get the SMS representation.
     */
    protected function notificationTypeName(): string
    {
        return 'student_absent';
    }

    protected function templateData(): array
    {
        return [
            'student_name'      => $this->student->first_name,
            'student_full_name' => trim($this->student->first_name . ' ' . $this->student->last_name),
            'date'              => $this->attendance->attendance_date->format('d M, Y'),
            'school_name'       => $this->school->name,
            'school_short_name' => $this->school->short_name,
        ];
    }

    public function toSms($notifiable)
    {
        $phone = $notifiable->routeNotificationForSms($this);

        if ($t = $this->renderTemplate('sms')) {
            return ['to' => $phone, 'message' => $t->body, 'dlt_template_id' => $t->dltTemplateId(), 'school' => $this->school];
        }

        $date = $this->attendance->attendance_date->format('d-m-Y');

        return [
            'to' => $phone,
            'message' => "Absent Notice: {$this->student->first_name} was absent on {$date} from {$this->school->short_name}. Please contact admin if this is an error."
        ];
    }

    /**
     * Get the WhatsApp representation.
     */
    public function toWhatsApp($notifiable)
    {
        $phone = $notifiable->routeNotificationForSms($this);

        if ($t = $this->renderTemplate('whatsapp')) {
            return ['school' => $this->school, 'to' => $phone, 'message' => $t->body];
        }

        $date = $this->attendance->attendance_date->format('d M, Y');

        $msg = "🚫 *Absent Notice*\n\n"
            . "Dear Parent,\n"
            . "This is to inform you that *{$this->student->first_name} {$this->student->last_name}* was marked *ABSENT* on *{$date}*.\n\n"
            . "Please ensure the student attends regular classes.\n"
            . "- {$this->school->name}";

        return [
            'school' => $this->school,
            'to' => $phone,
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
                'title' => $t->subject ?: '🚫 Absent Notice',
                'body' => $t->body,
                'data' => [
                    'type' => 'student_absent',
                    'student_id' => (string) $this->student->id
                ]
            ];
        }

        $date = $this->attendance->attendance_date->format('d M, Y');
        $title = "🚫 Absent Notice";
        $body = "{$this->student->first_name} was marked ABSENT on {$date}.";

        return [
            'school' => $this->school,
            'title' => $title,
            'body' => $body,
            'data' => [
                'type' => 'student_absent',
                'student_id' => (string) $this->student->id
            ]
        ];
    }
}
