<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use App\Channels\SmsChannel;
use App\Channels\WhatsAppChannel;
use App\Channels\FcmChannel;
use App\Models\Student;
use App\Models\School;
use Illuminate\Queue\SerializesModels;

class StudentBirthdayNotification extends Notification implements ShouldQueue
{
    use Queueable, SerializesModels, \App\Traits\AppliesSchoolSmtp, \App\Traits\RendersNotificationTemplates;

    public $student;
    public $school;
    public $settings;
    /** Optional personalised birthday card (Engagement module). */
    public $cardUrl;
    public $cardPath;

    /**
     * Create a new notification instance.
     *
     * @param  string|null $cardUrl  public URL of a rendered birthday card (push image)
     * @param  string|null $cardPath public-disk path of the same card (email inline attach)
     */
    public function __construct(Student $student, ?string $cardUrl = null, ?string $cardPath = null)
    {
        $this->student = $student;
        $this->school = $student->school;
        $this->cardUrl = $cardUrl;
        $this->cardPath = $cardPath;

        // Fetch settings for 'student_birthday'
        $this->settings = $this->school->notificationSettings()
            ->whereHas('type', fn($q) => $q->where('name', 'student_birthday'))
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
        $mail = $this->templatedMailMessage();

        if (!$mail) {
            $className = $this->student->currentSession->schoolClass->name ?? 'N/A';
            $sectionName = $this->student->currentSession->section->name ?? 'N/A';

            $mail = (new MailMessage)
                ->subject("Happy Birthday, {$this->student->first_name}!")
                ->greeting("Dear Parent,")
                ->line("On behalf of **{$this->school->name}**, we would like to wish your child, **{$this->student->first_name} {$this->student->last_name}** ({$className} - {$sectionName}), a very **Happy Birthday!** 🎂")
                ->line("We hope they have a wonderful day filled with joy and celebration.")
                ->line("Warm regards,")
                ->line($this->school->name);
        }

        // Attach the personalised card inline when one was rendered.
        if ($this->cardPath && \Illuminate\Support\Facades\Storage::disk('public')->exists($this->cardPath)) {
            $mail->attach(\Illuminate\Support\Facades\Storage::disk('public')->path($this->cardPath), [
                'as'   => 'birthday-card.png',
                'mime' => 'image/png',
            ]);
        }

        return $mail;
    }

    /**
     * Get the SMS representation of the notification.
     */
    protected function notificationTypeName(): string
    {
        return 'student_birthday';
    }

    protected function templateData(): array
    {
        $session = $this->student->currentSession ?? null;

        return [
            'student_name'      => $this->student->first_name,
            'student_full_name' => trim($this->student->first_name . ' ' . $this->student->last_name),
            'class'             => $session->schoolClass->name ?? '',
            'section'           => $session->section->name ?? '',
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

        $msg = "Dear Parent, {$this->school->name} wishes {$this->student->first_name} a very Happy Birthday! 🎂 Have a great day!";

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

        $className = $this->student->currentSession->schoolClass->name ?? '';
        $sectionName = $this->student->currentSession->section->name ?? '';

        $msg = "🎂 *Happy Birthday!* 🥳\n\n"
            . "Dear Parents,\nOn behalf of *{$this->school->name}*, we wish *{$this->student->first_name} {$this->student->last_name}* (Class: {$className}-{$sectionName}) a very Happy Birthday! 🎉\n\n"
            . "May this year bring lots of happiness and success.\n\n"
            . "Regards,\n"
            . "- *{$this->school->name}*";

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
                'title' => $t->subject ?: '🎂 Happy Birthday!',
                'body' => $t->body,
                'image' => $this->cardUrl,
                'data' => [
                    'type' => 'student_birthday',
                    'student_id' => (string) $this->student->id
                ]
            ];
        }

        $title = "🎂 Happy Birthday!";
        $body = "Wishing {$this->student->first_name} a very Happy Birthday from {$this->school->short_name}!";

        return [
            'school' => $this->school,
            'title' => $title,
            'body' => $body,
            'image' => $this->cardUrl,
            'data' => [
                'type' => 'student_birthday',
                'student_id' => (string) $this->student->id
            ]
        ];
    }
}
