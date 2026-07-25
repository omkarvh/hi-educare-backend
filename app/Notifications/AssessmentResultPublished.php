<?php

namespace App\Notifications;

use App\Channels\FcmChannel;
use App\Channels\SmsChannel;
use App\Channels\WhatsAppChannel;
use App\Models\AssessmentOccurrence;
use App\Models\AssessmentResult;
use App\Models\Student;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Parent/student alert that a continuous-assessment sitting has been published.
 *
 * Template-driven (sms/whatsapp/push) with a hardcoded fallback; email uses the
 * legacy MailMessage builder. Opt-in: via() returns [] unless the school has a
 * `assessment_result_published` notification setting enabled — so nothing is
 * sent by default, exactly like online_exam_publish.
 */
class AssessmentResultPublished extends Notification implements ShouldQueue
{
    use Queueable, \App\Traits\AppliesSchoolSmtp, \App\Traits\RendersNotificationTemplates;

    public AssessmentOccurrence $occurrence;
    public Student $student;
    public AssessmentResult $result;
    public $assessment;
    public $school;
    public $settings;

    public function __construct(AssessmentOccurrence $occurrence, Student $student, AssessmentResult $result)
    {
        $this->occurrence = $occurrence;
        $this->student    = $student;
        $this->result     = $result;
        $this->assessment = $occurrence->assessment;
        $this->school     = $this->assessment?->school;

        $this->settings = $this->school?->notificationSettings()
            ->whereHas('type', fn ($q) => $q->where('name', 'assessment_result_published'))
            ->first();
    }

    public function via($notifiable): array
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
        return 'assessment_result_published';
    }

    /** Human "15/20" or "Absent". */
    private function resultText(): string
    {
        if ($this->result->attendance_status === 'absent') {
            return 'Absent';
        }
        $marks = $this->result->marks_obtained;
        if ($marks === null) {
            return 'Not graded';
        }

        return rtrim(rtrim(number_format((float) $marks, 2), '0'), '.')
            . '/' . rtrim(rtrim(number_format((float) $this->result->max_marks, 2), '0'), '.');
    }

    protected function templateData(): array
    {
        return [
            'student_name'      => $this->student->first_name,
            'assessment_title'  => $this->assessment->title,
            'assessment_type'   => $this->assessment->type?->label() ?? '',
            'subject'           => $this->assessment->subject->name ?? '',
            'class'             => $this->assessment->schoolClass->name ?? '',
            'section'           => $this->assessment->section->name ?? '',
            'date'              => $this->occurrence->scheduled_date?->format('d M, Y') ?? '',
            'result_text'       => $this->resultText(),
            'marks_obtained'    => (string) ($this->result->marks_obtained ?? ''),
            'total_marks'       => (string) $this->result->max_marks,
            'percentage'        => $this->result->percentage !== null ? $this->result->percentage . '%' : '',
            'school_name'       => $this->school->name,
            'school_short_name' => $this->school->short_name,
        ];
    }

    public function toMail($notifiable): MailMessage
    {
        $this->applySchoolSmtp($this->school);

        // Superadmin-editable email template (platform default) takes over when active.
        if ($templated = $this->templatedMailMessage()) {
            return $templated;
        }

        return (new MailMessage)
            ->subject('Assessment Result: ' . $this->assessment->title)
            ->greeting('Hello ' . $this->student->first_name . ',')
            ->line('A new assessment result has been published.')
            ->line('**Assessment:** ' . $this->assessment->title)
            ->line('**Subject:** ' . ($this->assessment->subject->name ?? 'N/A'))
            ->line('**Result:** ' . $this->resultText())
            ->action('Open Portal', url('/parent/dashboard'))
            ->line('Keep it up!');
    }

    public function toSms($notifiable): array
    {
        if ($t = $this->renderTemplate('sms')) {
            return ['to' => $this->student->father_phone, 'message' => $t->body, 'dlt_template_id' => $t->dltTemplateId(), 'school' => $this->school];
        }

        $msg = "{$this->student->first_name} scored {$this->resultText()} in {$this->assessment->title} ({$this->assessment->subject->name}). - {$this->school->short_name}";

        return ['to' => $this->student->father_phone, 'message' => $msg, 'school' => $this->school];
    }

    public function toWhatsApp($notifiable): array
    {
        if ($t = $this->renderTemplate('whatsapp')) {
            return ['school' => $this->school, 'to' => $this->student->father_phone, 'message' => $t->body];
        }

        $subject = $this->assessment->subject->name ?? 'Subject';
        $msg = "📋 *Assessment Result*\n\n"
            . "Dear Parent,\n"
            . "*{$this->student->first_name}* scored *{$this->resultText()}* in *{$this->assessment->title}* ({$subject}).\n\n"
            . "Regards,\n"
            . "- {$this->school->name}";

        return ['school' => $this->school, 'to' => $this->student->father_phone, 'message' => $msg];
    }

    public function toFcm($notifiable): array
    {
        $data = [
            'type'          => 'assessment_result_published',
            'occurrence_id' => (string) $this->occurrence->id,
            'student_id'    => (string) $this->student->id,
        ];

        if ($t = $this->renderTemplate('push')) {
            return ['school' => $this->school, 'title' => $t->subject ?: '📋 Result Published', 'body' => $t->body, 'data' => $data];
        }

        return [
            'school' => $this->school,
            'title'  => '📋 Result Published',
            'body'   => "{$this->student->first_name}: {$this->resultText()} in {$this->assessment->title}.",
            'data'   => $data,
        ];
    }
}
