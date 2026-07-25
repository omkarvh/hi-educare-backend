<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use App\Channels\SmsChannel;
use App\Channels\WhatsAppChannel;
use App\Channels\FcmChannel;
use App\Models\Homework;
use App\Models\Student;

class HomeworkAssignedNotification extends Notification implements ShouldQueue
{
    use Queueable, \App\Traits\AppliesSchoolSmtp, \App\Traits\RendersNotificationTemplates;

    public $homework;
    public $student; // We pass the specific student being notified
    public $school;
    public $settings;

    /**
     * Create a new notification instance.
     */
    public function __construct(Homework $homework, Student $student)
    {
        $this->homework = $homework;
        $this->student = $student;
        $this->school = $homework->school;

        // Fetch settings for 'homework_assigned'
        $this->settings = $this->school->notificationSettings()
            ->whereHas('type', fn($q) => $q->where('name', 'homework_assigned'))
            ->first();
    }

    /**
     * Get the notification's delivery channels.
     */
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

        $subject = $this->homework->subject->name ?? 'Subject';

        return (new MailMessage)
            ->subject('New Homework: ' . $subject)
            ->greeting('Hello ' . $this->student->first_name . ',')
            ->line('New Homework has been assigned.')
            ->line("**Subject:** " . $subject)
            ->line("**Topic:** " . $this->homework->title)
            ->line("**Due Date:** " . $this->homework->due_date->format('d M, Y'))
            ->action('View Homework', url('/parent/homework'))
            ->line('Please submit on time.');
    }

    /**
     * Get the SMS representation.
     */
    protected function notificationTypeName(): string
    {
        return 'homework_assigned';
    }

    protected function templateData(): array
    {
        return [
            'student_name'      => $this->student->first_name,
            'subject'           => $this->homework->subject->name ?? 'Subject',
            'class'             => $this->homework->schoolClass->name ?? '',
            'section'           => $this->homework->section->name ?? '',
            'due_date'          => $this->homework->due_date->format('d M, Y'),
            'topic'             => $this->homework->title,
            'school_name'       => $this->school->name,
            'school_short_name' => $this->school->short_name,
        ];
    }

    public function toSms($notifiable)
    {
        if ($t = $this->renderTemplate('sms')) {
            return ['to' => $this->student->father_phone, 'message' => $t->body, 'dlt_template_id' => $t->dltTemplateId(), 'school' => $this->school];
        }

        $subject = $this->homework->subject->name ?? 'Sub';
        $due = $this->homework->due_date->format('d-m-Y');

        $msg = "HW: New {$subject} homework for {$this->student->first_name}. Due: {$due}. Check portal for details. - {$this->school->short_name}";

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

        $subject = $this->homework->subject->name ?? 'Subject';
        $className = $this->homework->schoolClass->name ?? '';
        $sectionName = $this->homework->section->name ?? '';

        $msg = "📚 *New Homework Assigned*\n\n"
            . "Dear Student/Parent,\n"
            . "New homework has been created for *{$this->student->first_name}*.\n\n"
            . "📖 *Subject:* {$subject}\n"
            . "🏫 *Class:* {$className} - {$sectionName}\n"
            . "📅 *Due Date:* {$this->homework->due_date->format('d M, Y')}\n"
            . "📝 *Topic:* {$this->homework->title}\n\n"
            . "Kindly submit your homework before the due date.\n"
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
                'title' => $t->subject ?: '📚 New Homework',
                'body' => $t->body,
                'data' => [
                    'type' => 'homework_assigned',
                    'homework_id' => (string) $this->homework->id,
                    'student_id' => (string) $this->student->id
                ]
            ];
        }

        $subject = $this->homework->subject->name ?? 'Subject';

        return [
            'school' => $this->school,
            'title' => "📚 New Homework: {$subject}",
            'body' => "New homework assigned to {$this->student->first_name}. Due: {$this->homework->due_date->format('d M, Y')}.",
            'data' => [
                'type' => 'homework_assigned',
                'homework_id' => (string) $this->homework->id,
                'student_id' => (string) $this->student->id
            ]
        ];
    }
}
