<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;
use App\Channels\SmsChannel;
use App\Channels\WhatsAppChannel; // Import custom channel
use App\Channels\FcmChannel;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Contracts\Queue\ShouldQueue;

class FeeDueNotification extends Notification implements ShouldQueue
{
    use Queueable, \App\Traits\AppliesSchoolSmtp, \App\Traits\RendersNotificationTemplates;

    public $student;
    public $amount;
    public $school;
    public $settings;

    public function __construct($student, $amount, $school)
    {
        $this->student = $student;
        $this->amount = $amount;
        $this->school = $school;

        // Fetch settings once
        $this->settings = $school->notificationSettings()
            ->whereHas('type', fn($q) => $q->where('name', 'fee_reminder_due'))
            ->first();
    }

    public function via($notifiable)
    {
        $channels = [];
        if (!$this->settings) return [];

        if ($this->settings->send_email && $this->school->canSendEmail()) $channels[] = 'mail';
        if ($this->settings->send_sms) $channels[] = SmsChannel::class;
        if ($this->settings->send_whatsapp) $channels[] = WhatsAppChannel::class;
        if ($this->settings->send_push && $this->school->fcm_enabled) $channels[] = FcmChannel::class;

        return $channels;
    }

    public function toMail($notifiable)
    {
        // Re-apply school-specific SMTP settings
        $this->applySchoolSmtp($this->school);

        // Superadmin-editable email template (platform default) takes over when active.
        if ($templated = $this->templatedMailMessage()) {
            return $templated;
        }

        return (new MailMessage)
            ->subject('Fee Reminder: ' . $this->student->first_name)
            ->line("Dear Parent, please pay the due amount of {$this->school->currency_symbol}{$this->amount} for {$this->student->first_name}.")
            ->action('Pay Now', url('/parent/fees'));
    }

    protected function notificationTypeName(): string
    {
        return 'fee_reminder_due';
    }

    protected function templateData(): array
    {
        return [
            'student_name'      => $this->student->first_name,
            'amount'            => $this->amount,
            'currency'          => $this->school->currency_symbol,
            'school_name'       => $this->school->name,
            'school_short_name' => $this->school->short_name,
        ];
    }

    public function toSms($notifiable)
    {
        if ($t = $this->renderTemplate('sms')) {
            return ['to' => $this->student->father_phone, 'message' => $t->body, 'dlt_template_id' => $t->dltTemplateId(), 'school' => $this->school];
        }

        return [
            'to' => $this->student->father_phone,
            'message' => "Fee Reminder: Please pay {$this->school->currency_symbol}{$this->amount} for {$this->student->first_name} before due date. - {$this->school->short_name}"
        ];
    }

    public function toWhatsApp($notifiable)
    {
        if ($t = $this->renderTemplate('whatsapp')) {
            return ['school' => $this->school, 'to' => $this->student->father_phone, 'message' => $t->body];
        }

        return [
            'school' => $this->school,
            'to' => $this->student->father_phone,
            'message' => "📢 *Fee Reminder*\n\nDear Parent,\nPlease pay fee amount *{$this->school->currency_symbol}{$this->amount}* for *{$this->student->first_name}*.\n\nIgnore if already paid.\n- {$this->school->name}"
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
                'title' => $t->subject ?: '📢 Fee Reminder',
                'body' => $t->body,
                'data' => [
                    'type' => 'fee_reminder_due',
                    'student_id' => (string) $this->student->id
                ]
            ];
        }

        return [
            'school' => $this->school,
            'title' => "📢 Fee Reminder",
            'body' => "Please pay {$this->school->currency_symbol}{$this->amount} for {$this->student->first_name}.",
            'data' => [
                'type' => 'fee_reminder_due',
                'student_id' => (string) $this->student->id
            ]
        ];
    }
}
