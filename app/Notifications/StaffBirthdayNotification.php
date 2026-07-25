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
use App\Models\Staff;
use App\Models\School;
use Illuminate\Queue\SerializesModels;

class StaffBirthdayNotification extends Notification implements ShouldQueue
{
    use Queueable, SerializesModels, \App\Traits\AppliesSchoolSmtp, \App\Traits\RendersNotificationTemplates;

    public Staff $staff;
    public School $school;
    public $settings;

    /**
     * Create a new notification instance.
     */
    public function __construct(Staff $staff)
    {
        $this->staff = $staff;
        $this->school = $staff->school;

        // Fetch settings for 'staff_birthday'
        $this->settings = $this->school->notificationSettings()
            ->whereHas('type', fn($q) => $q->where('name', 'staff_birthday'))
            ->first();
    }

    /**
     * Get the notification's delivery channels.
     */
    public function via($notifiable): array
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
    public function toMail($notifiable): MailMessage
    {
        $this->applySchoolSmtp($this->school);

        // Superadmin-editable email template (platform default) takes over when active.
        if ($templated = $this->templatedMailMessage()) {
            return $templated;
        }
        $staffName = trim(($this->staff->user->name ?? '') ?: ($this->staff->user->first_name ?? 'Staff'));

        return (new MailMessage)
            ->subject("Happy Birthday, {$staffName}! 🎂")
            ->greeting("Dear {$staffName},")
            ->line("On behalf of **{$this->school->name}**, we would like to wish you a very **Happy Birthday!** 🎂")
            ->line("We hope you have a wonderful day filled with joy and celebration.")
            ->line("Warm regards,")
            ->line($this->school->name);
    }

    /**
     * The notification type name used by the template renderer.
     */
    protected function notificationTypeName(): string
    {
        return 'staff_birthday';
    }

    /**
     * Template variable data for the template renderer.
     */
    protected function templateData(): array
    {
        $user = $this->staff->user;

        return [
            'staff_name'        => $user->first_name ?? $user->name ?? 'Staff',
            'staff_full_name'   => trim(($user->first_name ?? '') . ' ' . ($user->last_name ?? '')) ?: ($user->name ?? 'Staff'),
            'department'        => $this->staff->department ?? '',
            'designation'       => $this->staff->designation ?? '',
            'school_name'       => $this->school->name,
            'school_short_name' => $this->school->short_name,
        ];
    }

    /**
     * Get the SMS representation of the notification.
     */
    public function toSms($notifiable): array
    {
        $phone = $notifiable->routeNotificationForSms($this);

        if ($t = $this->renderTemplate('sms')) {
            return ['to' => $phone, 'message' => $t->body, 'dlt_template_id' => $t->dltTemplateId(), 'school' => $this->school];
        }

        $staffName = $this->staff->user->first_name ?? $this->staff->user->name ?? 'Staff';
        $msg = "Happy Birthday {$staffName}! 🎂 {$this->school->name} wishes you a wonderful day!";

        return [
            'to' => $phone,
            'message' => $msg,
        ];
    }

    /**
     * Get the WhatsApp representation.
     */
    public function toWhatsApp($notifiable): array
    {
        $phone = $notifiable->routeNotificationForSms($this);

        if ($t = $this->renderTemplate('whatsapp')) {
            return ['school' => $this->school, 'to' => $phone, 'message' => $t->body];
        }

        $user = $this->staff->user;
        $staffFullName = trim(($user->first_name ?? '') . ' ' . ($user->last_name ?? '')) ?: ($user->name ?? 'Staff');

        $msg = "🎂 *Happy Birthday!* 🥳\n\n"
            . "Dear *{$staffFullName}*,\n"
            . "On behalf of *{$this->school->name}*, we wish you a very Happy Birthday! 🎉\n\n"
            . "May this year bring lots of happiness and success.\n\n"
            . "Regards,\n"
            . "- *{$this->school->name}*";

        return [
            'school' => $this->school,
            'to' => $phone,
            'message' => $msg,
        ];
    }

    /**
     * Get the FCM representation.
     */
    public function toFcm($notifiable): array
    {
        if ($t = $this->renderTemplate('push')) {
            return [
                'school' => $this->school,
                'title' => $t->subject ?: '🎂 Happy Birthday!',
                'body' => $t->body,
                'data' => [
                    'type' => 'staff_birthday',
                    'staff_id' => (string) $this->staff->id,
                ],
            ];
        }

        $staffName = $this->staff->user->first_name ?? $this->staff->user->name ?? 'Staff';

        return [
            'school' => $this->school,
            'title' => '🎂 Happy Birthday!',
            'body' => "Wishing {$staffName} a very Happy Birthday from {$this->school->short_name}!",
            'data' => [
                'type' => 'staff_birthday',
                'staff_id' => (string) $this->staff->id,
            ],
        ];
    }
}
