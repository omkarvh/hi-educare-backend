<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use App\Channels\SmsChannel;
use App\Channels\WhatsAppChannel;
use App\Channels\FcmChannel;
use App\Models\StudentAttendance;

class StudentAttendanceNotification extends Notification implements ShouldQueue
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
        $this->school = $attendance->student->school;

        // Fetch settings for 'student_attendance'
        $this->settings = $this->school->notificationSettings()
            ->whereHas('type', fn($q) => $q->where('name', 'student_attendance'))
            ->first();
    }

    /**
     * Get the notification's delivery channels.
     */
    public function via($notifiable)
    {
        $channels = [];

        // FALLBACK: no per-type settings row yet. Gate on canSendEmail(), the
        // same check the configured path uses — mail_enabled alone is the
        // school's OWN-SMTP toggle and says nothing about whether mail may be
        // sent, so testing it here let schools with an incomplete mail_config
        // fall through onto the platform relay.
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
        // Re-apply school-specific SMTP settings
        $this->applySchoolSmtp($this->school);

        // Superadmin-editable email template (platform default) takes over when active.
        if ($templated = $this->templatedMailMessage()) {
            return $templated;
        }

        $status = strtoupper($this->attendance->status);
        $date = $this->attendance->attendance_date->format('d M, Y');

        return (new MailMessage)
            ->subject("Attendance Alert: {$this->student->first_name} is {$status}")
            ->greeting("Dear Parent/Guardian,")
            ->line("This is to inform you that **{$this->student->first_name} {$this->student->last_name}** has been marked as **{$status}** today ({$date}).")
            ->line("Thank you for your cooperation.")
            ->line($this->school->name);
    }

    /**
     * Get the SMS representation.
     */
    protected function notificationTypeName(): string
    {
        return 'student_attendance';
    }

    protected function templateData(): array
    {
        return [
            'student_name'      => $this->student->first_name,
            'student_full_name' => trim($this->student->first_name . ' ' . $this->student->last_name),
            'status'            => strtoupper($this->attendance->status),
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

        $status = strtoupper($this->attendance->status);
        $date = $this->attendance->attendance_date->format('d-m-Y');

        return [
            'to' => $phone,
            'message' => "Attendance Alert: {$this->student->first_name} was marked {$status} on {$date} at {$this->school->short_name}."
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

        $status = strtoupper($this->attendance->status);
        $date = $this->attendance->attendance_date->format('d M, Y');

        $msg = "📢 *Attendance Alert*\n\n"
            . "Dear Parent,\n"
            . "Student *{$this->student->first_name}* has been marked as *{$status}* on *{$date}*.\n\n"
            . "Regards,\n"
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
                'title' => $t->subject ?: '📢 Attendance Alert',
                'body' => $t->body,
                'data' => [
                    'type' => 'student_attendance',
                    'student_id' => (string) $this->student->id,
                    'status' => $this->attendance->status
                ]
            ];
        }

        $status = strtoupper($this->attendance->status);
        $date = $this->attendance->attendance_date->format('d M, Y');
        $title = "Attendance Alert: {$status}";
        $body = "{$this->student->first_name} was marked {$status} on {$date}.";

        return [
            'school' => $this->school,
            'title' => $title,
            'body' => $body,
            'data' => [
                'type' => 'student_attendance',
                'student_id' => (string) $this->student->id,
                'status' => $this->attendance->status
            ]
        ];
    }
}
