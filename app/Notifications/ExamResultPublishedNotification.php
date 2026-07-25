<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use App\Channels\SmsChannel;
use App\Channels\WhatsAppChannel; // Your custom channel
use App\Channels\FcmChannel;
use App\Models\Student;
use App\Models\ReportCardSetup;

class ExamResultPublishedNotification extends Notification implements ShouldQueue
{
    use Queueable, \App\Traits\AppliesSchoolSmtp, \App\Traits\RendersNotificationTemplates;

    public $student;
    public $reportCardSetup;
    public $school;
    public $settings;

    public function __construct(Student $student, ReportCardSetup $reportCardSetup)
    {
        $this->student = $student;
        $this->reportCardSetup = $reportCardSetup;
        $this->school = $student->school;

        // Fetch settings for 'exam_result'
        $this->settings = $this->school->notificationSettings()
            ->whereHas('type', fn($q) => $q->where('name', 'exam_result'))
            ->first();
    }

    public function via($notifiable)
    {
        $channels = [];
        if (!$this->settings) return [];

        if ($this->settings->send_email && $this->school->canSendEmail()) $channels[] = 'mail';

        // Only add SMS/WhatsApp if school globally enables them + notification setting is on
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

    public function toMail($notifiable)
    {
        // Re-apply school-specific SMTP settings for background queue
        $this->applySchoolSmtp($this->school);

        // Superadmin-editable email template (platform default) takes over when active.
        if ($templated = $this->templatedMailMessage()) {
            return $templated;
        }

        return (new MailMessage)
            ->subject('Result Published: ' . $this->reportCardSetup->name)
            ->greeting('Dear Parent/Guardian,')
            ->line("The result for **{$this->reportCardSetup->name}** has been published for **{$this->student->first_name} {$this->student->last_name}** (Roll No: {$this->student->roll_no}).")
            ->action('View Marksheet', url('/parent/exams'))
            ->line('Please log in to the student portal to view the detailed report card.');
    }

    protected function notificationTypeName(): string
    {
        return 'exam_result';
    }

    protected function templateData(): array
    {
        $session = $this->student->currentSession ?? null;

        return [
            'student_name' => $this->student->first_name,
            'exam'         => $this->reportCardSetup->name,
            'roll_no'      => $this->student->roll_no,
            'class'        => $session->schoolClass->name ?? '',
            'section'      => $session->section->name ?? '',
            'school_name'  => $this->school->name,
        ];
    }

    public function toSms($notifiable)
    {
        if ($t = $this->renderTemplate('sms')) {
            return ['to' => $this->student->father_phone, 'message' => $t->body, 'dlt_template_id' => $t->dltTemplateId(), 'school' => $this->school];
        }

        $msg = "Dear {$this->student->first_name} - {$this->student->roll_no}, your {$this->reportCardSetup->name} result has been published. - {$this->school->short_name}";

        return [
            'to' => $this->student->father_phone, // Assuming father is primary contact
            'message' => $msg
        ];
    }

    public function toWhatsApp($notifiable)
    {
        if ($t = $this->renderTemplate('whatsapp')) {
            return ['school' => $this->school, 'to' => $this->student->father_phone, 'message' => $t->body];
        }

        // WhatsApp supports bolding with asterisks
        $msg = "📊 *Exam Result Declared*\n\n"
            . "Dear {$this->student->first_name} - {$this->student->roll_no},\n"
            . "Your result for *{$this->reportCardSetup->name}* has been published.\n\n"
            . "Please check the school app/portal for details.\n"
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
                'title' => $t->subject ?: '📊 Exam Result Declared',
                'body' => $t->body,
                'data' => [
                    'type' => 'exam_result',
                    'report_card_setup_id' => (string) $this->reportCardSetup->id,
                    'student_id' => (string) $this->student->id
                ]
            ];
        }

        return [
            'school' => $this->school,
            'title' => "📊 Exam Result Declared",
            'body' => "Result for {$this->reportCardSetup->name} has been published for {$this->student->first_name}.",
            'data' => [
                'type' => 'exam_result',
                'report_card_setup_id' => (string) $this->reportCardSetup->id,
                'student_id' => (string) $this->student->id
            ]
        ];
    }
}
