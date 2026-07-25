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
use Illuminate\Queue\SerializesModels;

class StudentPunchOutNotification extends Notification implements ShouldQueue
{
    use Queueable, SerializesModels, \App\Traits\AppliesSchoolSmtp, \App\Traits\RendersNotificationTemplates;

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
        $this->school = $this->student->school;

        // Fetch settings for 'student_punch_out'
        $this->settings = $this->school->notificationSettings()
            ->whereHas('type', fn($q) => $q->where('name', 'student_punch_out'))
            ->first();
    }

    /**
     * Get the notification's delivery channels.
     */
    public function via($notifiable)
    {
        $channels = [];

        if (!$this->settings) {
            return $channels;
        }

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
        $time = $this->attendance->punch_out_time ? $this->attendance->punch_out_time->format('h:i A') : 'N/A';
        $date = $this->attendance->attendance_date->format('d M, Y');

        return (new MailMessage)
            ->subject("Punch-Out Alert: {$this->student->first_name} has left school")
            ->greeting("Dear Parent/Guardian,")
            ->line("This is to inform you that **{$this->student->first_name} {$this->student->last_name}** has punched out and left school at **{$time}** today (**{$date}**).")
            ->line("Thank you for your cooperation.")
            ->line($this->school->name);
    }

    /**
     * Get the SMS representation of the notification.
     */
    protected function notificationTypeName(): string
    {
        return 'student_punch_out';
    }

    protected function templateData(): array
    {
        return [
            'student_name'      => $this->student->first_name,
            'time'              => $this->attendance->punch_out_time ? $this->attendance->punch_out_time->format('h:i A') : 'N/A',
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

        $time = $this->attendance->punch_out_time ? $this->attendance->punch_out_time->format('h:i A') : 'N/A';
        $date = $this->attendance->attendance_date->format('d-m-Y');

        $msg = "Punch-Out Alert: {$this->student->first_name} left school at {$time} on {$date}. - {$this->school->short_name}";

        return [
            'to' => $phone,
            'message' => $msg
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

        $time = $this->attendance->punch_out_time ? $this->attendance->punch_out_time->format('h:i A') : 'N/A';
        $date = $this->attendance->attendance_date->format('d M, Y');

        $msg = "🚪 *Punch-Out Alert*\n\n"
            . "Dear Parent,\nStudent *{$this->student->first_name}* has punched out at *{$time}* on *{$date}*.\n\n"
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
                'title' => $t->subject ?: '🚪 Punch-Out Alert',
                'body' => $t->body,
                'data' => [
                    'type' => 'student_punch_out',
                    'student_id' => (string) $this->student->id
                ]
            ];
        }

        $time = $this->attendance->punch_out_time ? $this->attendance->punch_out_time->format('h:i A') : 'N/A';
        $title = "🚪 Punch-Out Alert";
        $body = "{$this->student->first_name} left school at {$time}.";

        return [
            'school' => $this->school,
            'title' => $title,
            'body' => $body,
            'data' => [
                'type' => 'student_punch_out',
                'student_id' => (string) $this->student->id
            ]
        ];
    }
}
