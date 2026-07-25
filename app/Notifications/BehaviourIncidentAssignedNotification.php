<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use App\Channels\SmsChannel;
use App\Channels\WhatsAppChannel;
use App\Channels\FcmChannel;
use App\Models\StudentBehaviorRecord;

class BehaviourIncidentAssignedNotification extends Notification implements ShouldQueue
{
    use Queueable, \App\Traits\AppliesSchoolSmtp, \App\Traits\RendersNotificationTemplates;

    public $record;
    public $student;
    public $school;
    public $settings;

    /**
     * Create a new notification instance.
     */
    public function __construct(StudentBehaviorRecord $record)
    {
        $this->record = $record;
        $this->student = $record->student;
        $this->school = $record->school;

        // Fetch settings for 'behaviour_incident'
        // Ensure this key exists in your notification_types table
        $this->settings = $this->school->notificationSettings()
            ->whereHas('type', fn($q) => $q->where('name', 'behaviour_incident'))
            ->first();
    }

    /**
     * Get the notification's delivery channels.
     */
    public function via($notifiable)
    {
        $channels = [];
        // If settings not configured, send nothing
        if (!$this->settings) return [];

        if ($this->settings->send_email && $this->school->canSendEmail()) $channels[] = 'mail';

        // Check global school switch + specific notification switch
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

        $typeLabel = ucfirst($this->record->type); // Positive / Negative

        return (new MailMessage)
            ->subject("Behaviour Incident Reported: {$this->student->first_name}")
            ->greeting("Dear Parent/Student,")
            ->line("A new **{$typeLabel}** behaviour incident has been recorded.")
            ->line("**Title:** {$this->record->title}")
            ->line("**Description:** {$this->record->description}")
            ->line("**Date:** " . $this->record->record_date->format('d M, Y'))
            ->line("**Recorded By:** " . ($this->record->staff->user->name ?? 'Staff'))
            ->action('View Details', url('/parent/dashboard')) // Adjust route as needed
            ->line('Thank you.');
    }

    /**
     * Get the SMS representation.
     */
    protected function notificationTypeName(): string
    {
        return 'behaviour_incident';
    }

    protected function templateData(): array
    {
        return [
            'student_name'      => $this->student->first_name,
            'student_full_name' => trim($this->student->first_name . ' ' . $this->student->last_name),
            'incident_title'    => $this->record->title,
            'incident_type'     => $this->record->type,
            'incident_date'     => $this->record->record_date->format('d M, Y'),
            'description'        => $this->record->description,
            'school_name'        => $this->school->name,
            'school_short_name'  => $this->school->short_name,
        ];
    }

    public function toSms($notifiable)
    {
        $phone = $this->getPhoneNumber($notifiable);

        if ($t = $this->renderTemplate('sms')) {
            return ['to' => $phone, 'message' => $t->body, 'dlt_template_id' => $t->dltTemplateId(), 'school' => $this->school];
        }

        $msg = "Behav. Notice: A new {$this->record->title} ({$this->record->type}) incident has been recorded for {$this->student->first_name} on {$this->record->record_date->format('d-m-Y')}. - {$this->school->short_name}";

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
        // Construct detailed message based on your requirements
        $msg = "⚠️ *Behaviour Incident Assigned*\n\n"
            . "A new *{$this->record->title}* behaviour incident ({$this->record->type}) is assigned.\n\n"
            . "👤 *Student:* {$this->student->first_name} {$this->student->last_name}\n"
            . "📅 *Date:* {$this->record->record_date->format('d M, Y')}\n"
            . "📝 *Description:* {$this->record->description}\n\n"
            . "Please contact the school administration for more details.\n"
            . "- {$this->school->name}";

        $phone = $this->getPhoneNumber($notifiable);

        if ($t = $this->renderTemplate('whatsapp')) {
            return ['school' => $this->school, 'to' => $phone, 'message' => $t->body];
        }

        return [
            'school' => $this->school,
            'to' => $phone,
            'message' => $msg
        ];
    }

    /**
     * Helper to get phone number based on notifiable entity
     */
    private function getPhoneNumber($notifiable)
    {
        // If notifying a User (Parent/Student account)
        if (method_exists($notifiable, 'routeNotificationFor')) {
            // Check if it's a student user or parent user
            if ($notifiable->user_type === 'student') {
                return $this->student->student_phone ?? $this->student->father_phone;
            } elseif ($notifiable->user_type === 'parent') {
                return $this->student->father_phone; // Or guardian_phone
            }
        }

        // Fallback
        return $this->student->father_phone;
    }

    /**
     * Get the FCM representation.
     */
    public function toFcm($notifiable)
    {
        if ($t = $this->renderTemplate('push')) {
            return [
                'school' => $this->school,
                'title' => $t->subject ?: '⚠️ Behaviour Incident',
                'body' => $t->body,
                'data' => [
                    'type' => 'behaviour_incident',
                    'record_id' => (string) $this->record->id,
                    'student_id' => (string) $this->student->id
                ]
            ];
        }

        $typeLabel = ucfirst($this->record->type); // Positive / Negative

        return [
            'school' => $this->school,
            'title' => "⚠️ Behaviour Incident: {$typeLabel}",
            'body' => "A new {$this->record->type} incident has been assigned for {$this->student->first_name}: {$this->record->title}.",
            'data' => [
                'type' => 'behaviour_incident',
                'record_id' => (string) $this->record->id,
                'student_id' => (string) $this->student->id
            ]
        ];
    }
}
