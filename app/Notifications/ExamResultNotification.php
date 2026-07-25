<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;
use Illuminate\Contracts\Queue\ShouldQueue;
use App\Channels\SmsChannel;
use App\Channels\WhatsAppChannel;
use App\Channels\FcmChannel;

class ExamResultNotification extends Notification implements ShouldQueue
{
    use Queueable, \App\Traits\AppliesSchoolSmtp, \App\Traits\RendersNotificationTemplates;
    public $student;
    public $examName;
    public $school;
    public $settings;

    public function __construct($student, $examName)
    {
        $this->student = $student;
        $this->examName = $examName;
        $this->school = $student->school;

        $this->settings = $this->school->notificationSettings()
            ->whereHas('type', fn($q) => $q->where('name', 'exam_result'))
            ->first();
    }

    /**
     * Maps this notification to its notification_types.name (template lookup key).
     */
    protected function notificationTypeName(): string
    {
        return 'exam_result';
    }

    /**
     * Variables exposed to editable templates. Keys MUST match the placeholders
     * declared in App\Support\Notifications\TemplateVariables::for('exam_result').
     */
    protected function templateData(): array
    {
        $session = $this->student->currentSession ?? null;

        return [
            'student_name' => $this->student->first_name,
            'exam'         => $this->examName,
            'roll_no'      => $this->student->roll_no,
            'class'        => $session->schoolClass->name ?? '',
            'section'      => $session->section->name ?? '',
            'school_name'  => $this->school->name,
        ];
    }

    public function via($notifiable)
    {
        $channels = [];
        if (!$this->settings) return [];
        if ($this->settings->send_email && $this->school->canSendEmail()) $channels[] = 'mail';
        if ($this->settings->send_sms && $this->school->canSendSms()) $channels[] = SmsChannel::class;
        if ($this->settings->send_whatsapp && $this->school->whatsapp_enabled) $channels[] = WhatsAppChannel::class;
        if ($this->settings->send_push && $this->school->fcm_enabled) $channels[] = FcmChannel::class;
        return $channels;
    }

    public function toMail($notifiable)
    {
        $this->applySchoolSmtp($this->school);

        // Superadmin-editable email template (platform default) takes over when active.
        if ($templated = $this->templatedMailMessage()) {
            return $templated;
        }

        return (new \Illuminate\Notifications\Messages\MailMessage)
            ->subject('Exam Result: ' . $this->examName)
            ->greeting('Hello,')
            ->line("The result for **{$this->examName}** has been published for **{$this->student->first_name}**.")
            ->action('View Result', url('/parent/exams'))
            ->line('Please log in to the portal to view the detailed marksheet.');
    }

    public function toSms($notifiable)
    {
        // Template path (active template exists) → otherwise legacy hardcoded.
        if ($t = $this->renderTemplate('sms')) {
            return [
                'to' => $this->student->father_phone,
                'message' => $t->body,
                'dlt_template_id' => $t->dltTemplateId(),
                'school' => $this->school,
            ];
        }

        return [
            'to' => $this->student->father_phone,
            'message' => "Dear {$this->student->first_name}, your {$this->examName} result has been published. Check portal for details."
        ];
    }

    public function toWhatsApp($notifiable)
    {
        if ($t = $this->renderTemplate('whatsapp')) {
            return [
                'school' => $this->school,
                'to' => $this->student->father_phone,
                'message' => $t->body,
            ];
        }

        return [
            'school' => $this->school,
            'to' => $this->student->father_phone,
            'message' => "🎓 *Exam Result Declared*\n\nDear Parent,\nThe result for *{$this->examName}* has been published for *{$this->student->first_name}* ({$this->student->roll_no}).\n\nPlease check the mobile app or portal for marksheet."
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
                'title' => $t->subject ?: "🎓 Exam Result Declared",
                'body' => $t->body,
                'data' => [
                    'type' => 'exam_result',
                    'student_id' => (string) $this->student->id
                ]
            ];
        }

        return [
            'school' => $this->school,
            'title' => "🎓 Exam Result Declared",
            'body' => "The result for {$this->examName} has been published for {$this->student->first_name}.",
            'data' => [
                'type' => 'exam_result',
                'student_id' => (string) $this->student->id
            ]
        ];
    }
}
