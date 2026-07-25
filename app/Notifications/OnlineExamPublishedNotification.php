<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use App\Channels\SmsChannel;
use App\Channels\WhatsAppChannel;
use App\Channels\FcmChannel;
use App\Models\OnlineExam;
use App\Models\Student;

/**
 * Parent-facing alert that a new online exam has been scheduled/published for the
 * student's class & section. Online exams have no manual "publish" step (status is
 * a time-based accessor), so creation is the publish event.
 *
 * Template-driven (sms/whatsapp/push) with a legacy hardcoded fallback; email
 * stays on the legacy MailMessage builder, matching the other wired classes.
 */
class OnlineExamPublishedNotification extends Notification implements ShouldQueue
{
    use Queueable, \App\Traits\AppliesSchoolSmtp, \App\Traits\RendersNotificationTemplates;

    public $exam;
    public $student;
    public $school;
    public $settings;

    public function __construct(OnlineExam $exam, Student $student)
    {
        $this->exam    = $exam;
        $this->student = $student;
        $this->school  = $exam->school;

        $this->settings = $this->school?->notificationSettings()
            ->whereHas('type', fn($q) => $q->where('name', 'online_exam_publish'))
            ->first();
    }

    public function via($notifiable)
    {
        $s = $this->settings;
        if (!$s || !$this->school) {
            return [];
        }

        $channels = [];
        if ($s->send_email && $this->school->canSendEmail()) {
            $channels[] = 'mail';
        }
        if ($s->send_sms && $this->school->canSendSms()) {
            $channels[] = SmsChannel::class;
        }
        if ($s->send_whatsapp && $this->school->whatsapp_enabled) {
            $channels[] = WhatsAppChannel::class;
        }
        if ($s->send_push && $this->school->fcm_enabled) {
            $channels[] = FcmChannel::class;
        }

        return $channels;
    }

    protected function notificationTypeName(): string
    {
        return 'online_exam_publish';
    }

    protected function templateData(): array
    {
        return [
            'student_name'      => $this->student->first_name,
            'exam_title'        => $this->exam->title,
            'subject'           => $this->exam->subject->name ?? '',
            'class'             => $this->exam->schoolClass->name ?? '',
            'section'           => $this->exam->section->name ?? '',
            'start_time'        => $this->exam->start_time?->format('d M, Y h:i A') ?? '',
            'duration'          => (string) $this->exam->duration_minutes,
            'total_marks'       => (string) $this->exam->total_marks,
            'school_name'       => $this->school->name,
            'school_short_name' => $this->school->short_name,
        ];
    }

    public function toMail($notifiable)
    {
        $this->applySchoolSmtp($this->school);

        // Superadmin-editable email template (platform default) takes over when active.
        if ($templated = $this->templatedMailMessage()) {
            return $templated;
        }

        return (new MailMessage)
            ->subject('New Online Exam: ' . $this->exam->title)
            ->greeting('Hello ' . $this->student->first_name . ',')
            ->line('A new online exam has been scheduled.')
            ->line('**Exam:** ' . $this->exam->title)
            ->line('**Subject:** ' . ($this->exam->subject->name ?? 'N/A'))
            ->line('**Starts:** ' . ($this->exam->start_time?->format('d M, Y h:i A') ?? 'N/A'))
            ->line('**Duration:** ' . $this->exam->duration_minutes . ' minutes')
            ->action('Open Portal', url('/parent/online-exams'))
            ->line('All the best!');
    }

    public function toSms($notifiable)
    {
        if ($t = $this->renderTemplate('sms')) {
            return ['to' => $this->student->father_phone, 'message' => $t->body, 'dlt_template_id' => $t->dltTemplateId(), 'school' => $this->school];
        }

        $start = $this->exam->start_time?->format('d-m-Y h:i A') ?? '';
        $msg = "Online Exam: '{$this->exam->title}' scheduled for {$this->student->first_name} on {$start}. Check portal. - {$this->school->short_name}";

        return ['to' => $this->student->father_phone, 'message' => $msg, 'school' => $this->school];
    }

    public function toWhatsApp($notifiable)
    {
        if ($t = $this->renderTemplate('whatsapp')) {
            return ['school' => $this->school, 'to' => $this->student->father_phone, 'message' => $t->body];
        }

        $subject = $this->exam->subject->name ?? 'Subject';
        $start = $this->exam->start_time?->format('d M, Y h:i A') ?? '';
        $msg = "📝 *New Online Exam Published*\n\n"
            . "Dear Student/Parent,\n"
            . "A new online exam has been scheduled for *{$this->student->first_name}*.\n\n"
            . "📖 *Subject:* {$subject}\n"
            . "📝 *Exam:* {$this->exam->title}\n"
            . "🕒 *Starts:* {$start}\n"
            . "⏱️ *Duration:* {$this->exam->duration_minutes} mins\n\n"
            . "Please be ready and attempt on time.\n"
            . "- {$this->school->name}";

        return ['school' => $this->school, 'to' => $this->student->father_phone, 'message' => $msg];
    }

    public function toFcm($notifiable)
    {
        if ($t = $this->renderTemplate('push')) {
            return [
                'school' => $this->school,
                'title'  => $t->subject ?: '📝 New Online Exam',
                'body'   => $t->body,
                'data'   => ['type' => 'online_exam_publish', 'online_exam_id' => (string) $this->exam->id, 'student_id' => (string) $this->student->id],
            ];
        }

        return [
            'school' => $this->school,
            'title'  => '📝 New Online Exam',
            'body'   => "{$this->exam->title} scheduled for {$this->student->first_name}.",
            'data'   => ['type' => 'online_exam_publish', 'online_exam_id' => (string) $this->exam->id, 'student_id' => (string) $this->student->id],
        ];
    }
}
