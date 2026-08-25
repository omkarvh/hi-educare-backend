<?php

namespace App\Notifications;

use App\Channels\FcmChannel;
use App\Channels\SmsChannel;
use App\Channels\WhatsAppChannel;
use App\Models\DatesheetPublication;
use App\Models\Exam;
use App\Models\Student;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Parent-facing alert that an exam's datesheet has been published.
 *
 * 'database' always (the in-app Notification Center), plus mail / SMS / WhatsApp
 * / push only when the school's `exam_datesheet` settings row enables them AND
 * the channel is actually available — this is a bulk send to every parent in the
 * covered classes, so it must respect the school's gateway availability and the
 * mail circuit breaker rather than firing blind.
 */
class ExamDatesheetPublishedNotification extends Notification implements ShouldQueue
{
    use Queueable, \App\Traits\AppliesSchoolSmtp, \App\Traits\RendersNotificationTemplates;

    public $exam;
    public $publication;
    public $student;
    public $school;
    public $settings;

    public function __construct(Exam $exam, DatesheetPublication $publication, Student $student)
    {
        $this->exam        = $exam;
        $this->publication = $publication;
        $this->student     = $student;
        $this->school      = $exam->school;

        $this->settings = $this->school?->notificationSettings()
            ->whereHas('type', fn ($q) => $q->where('name', 'exam_datesheet'))
            ->first();
    }

    public function via($notifiable): array
    {
        $channels = ['database'];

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

    protected function notificationTypeName(): string
    {
        return 'exam_datesheet';
    }

    protected function templateData(): array
    {
        return [
            'exam_name'         => $this->exam->name,
            'exam_start_date'   => optional($this->exam->start_date)->format('d M, Y') ?? '',
            'student_name'      => $this->student->first_name,
            'student_full_name' => trim($this->student->first_name . ' ' . $this->student->last_name),
            'school_name'       => $this->school->name ?? '',
            'school_short_name' => $this->school->short_name ?? '',
        ];
    }

    /** Stored representation for the in-app Notification Center. */
    public function toArray($notifiable): array
    {
        return [
            'type'    => 'exam_datesheet',
            'title'   => $this->title(),
            'body'    => $this->body(),
            'icon'    => 'event_note',
            'exam_id' => $this->exam->id,
        ];
    }

    public function toMail($notifiable)
    {
        $this->applySchoolSmtp($this->school);

        if ($mail = $this->templatedMailMessage()) {
            return $mail;
        }

        $mail = (new MailMessage)
            ->subject($this->title())
            ->greeting('Dear Parent,')
            ->line($this->body());

        if ($this->publication->notes) {
            $mail->line('**Note from the school:** ' . $this->publication->notes);
        }

        return $mail
            ->line('You can view the full datesheet in the ' . ($this->school->short_name ?? 'school') . ' parent app.')
            ->line('Regards,')
            ->line($this->school->name ?? '');
    }

    public function toSms($notifiable): array
    {
        $phone = $notifiable->routeNotificationForSms($this);

        if ($t = $this->renderTemplate('sms')) {
            return ['to' => $phone, 'message' => $t->body, 'dlt_template_id' => $t->dltTemplateId(), 'school' => $this->school];
        }

        return ['to' => $phone, 'message' => $this->body() . ' View it in the app.'];
    }

    public function toWhatsApp($notifiable): array
    {
        $phone = $notifiable->routeNotificationForSms($this);

        if ($t = $this->renderTemplate('whatsapp')) {
            return ['school' => $this->school, 'to' => $phone, 'message' => $t->body];
        }

        $msg = "🗓️ *{$this->title()}*\n\nDear Parents,\n" . $this->body();

        if ($this->publication->notes) {
            $msg .= "\n\n_" . $this->publication->notes . '_';
        }

        return ['school' => $this->school, 'to' => $phone, 'message' => $msg . "\n\nRegards,\n- *{$this->school->name}*"];
    }

    public function toFcm($notifiable): array
    {
        if ($t = $this->renderTemplate('push')) {
            return [
                'school' => $this->school,
                'title'  => $t->subject ?: $this->title(),
                'body'   => $t->body,
                'data'   => ['type' => 'exam_datesheet', 'exam_id' => (string) $this->exam->id],
            ];
        }

        return [
            'school' => $this->school,
            'title'  => $this->title(),
            'body'   => $this->body(),
            'data'   => ['type' => 'exam_datesheet', 'exam_id' => (string) $this->exam->id],
        ];
    }

    /** A re-publish says so, so a parent knows to look again rather than ignore it. */
    private function title(): string
    {
        return $this->publication->revision > 1
            ? "Revised Datesheet: {$this->exam->name}"
            : "Datesheet Published: {$this->exam->name}";
    }

    private function body(): string
    {
        $start = optional($this->exam->start_date)->format('d M, Y');

        return $this->publication->revision > 1
            ? "The datesheet for {$this->exam->name} has been updated. Please check the new dates."
            : "The datesheet for {$this->exam->name} is now available" . ($start ? ", starting {$start}." : '.');
    }
}
