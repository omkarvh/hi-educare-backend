<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Support\Carbon;
use App\Channels\SmsChannel;
use App\Channels\WhatsAppChannel;
use App\Channels\FcmChannel;
use App\Models\LibraryBook;
use App\Models\Student;

/**
 * Parent-facing alert that a library book has been issued to the student.
 * Template-driven (sms/whatsapp/push) with a legacy hardcoded fallback.
 */
class LibraryBookIssuedNotification extends Notification implements ShouldQueue
{
    use Queueable, \App\Traits\AppliesSchoolSmtp, \App\Traits\RendersNotificationTemplates;

    public $book;
    public $student;
    public $school;
    public $settings;
    public ?string $issueDate;
    public ?string $dueDate;

    public function __construct(LibraryBook $book, Student $student, ?string $issueDate, ?string $dueDate)
    {
        $this->book      = $book;
        $this->student   = $student;
        $this->issueDate = $issueDate;
        $this->dueDate   = $dueDate;
        $this->school    = $student->school;

        $this->settings = $this->school?->notificationSettings()
            ->whereHas('type', fn($q) => $q->where('name', 'library_book_issue'))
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
        return 'library_book_issue';
    }

    private function fmt(?string $date): string
    {
        if (!$date) {
            return '';
        }
        try {
            return Carbon::parse($date)->format('d M, Y');
        } catch (\Throwable $e) {
            return (string) $date;
        }
    }

    protected function templateData(): array
    {
        return [
            'student_name'      => $this->student->first_name,
            'book_title'        => $this->book->title,
            'issue_date'        => $this->fmt($this->issueDate),
            'due_date'          => $this->fmt($this->dueDate),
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
            ->subject('Library Book Issued: ' . $this->book->title)
            ->greeting('Hello,')
            ->line("A library book has been issued to {$this->student->first_name}.")
            ->line('**Book:** ' . $this->book->title)
            ->line('**Issued:** ' . $this->fmt($this->issueDate))
            ->line('**Return by:** ' . $this->fmt($this->dueDate))
            ->line('Please ensure the book is returned on or before the due date.');
    }

    public function toSms($notifiable)
    {
        if ($t = $this->renderTemplate('sms')) {
            return ['to' => $this->student->father_phone, 'message' => $t->body, 'dlt_template_id' => $t->dltTemplateId(), 'school' => $this->school];
        }

        $msg = "Library: '{$this->book->title}' issued to {$this->student->first_name}. Return by {$this->fmt($this->dueDate)}. - {$this->school->short_name}";

        return ['to' => $this->student->father_phone, 'message' => $msg, 'school' => $this->school];
    }

    public function toWhatsApp($notifiable)
    {
        if ($t = $this->renderTemplate('whatsapp')) {
            return ['school' => $this->school, 'to' => $this->student->father_phone, 'message' => $t->body];
        }

        $msg = "📚 *Library Book Issued*\n\n"
            . "Dear Parent,\n"
            . "A library book has been issued to *{$this->student->first_name}*.\n\n"
            . "📖 *Book:* {$this->book->title}\n"
            . "📅 *Issued:* {$this->fmt($this->issueDate)}\n"
            . "⏰ *Return by:* {$this->fmt($this->dueDate)}\n\n"
            . "Please return the book on time to avoid fines.\n"
            . "- {$this->school->name}";

        return ['school' => $this->school, 'to' => $this->student->father_phone, 'message' => $msg];
    }

    public function toFcm($notifiable)
    {
        if ($t = $this->renderTemplate('push')) {
            return [
                'school' => $this->school,
                'title'  => $t->subject ?: '📚 Library Book Issued',
                'body'   => $t->body,
                'data'   => ['type' => 'library_book_issue', 'student_id' => (string) $this->student->id],
            ];
        }

        return [
            'school' => $this->school,
            'title'  => '📚 Library Book Issued',
            'body'   => "'{$this->book->title}' issued to {$this->student->first_name}. Return by {$this->fmt($this->dueDate)}.",
            'data'   => ['type' => 'library_book_issue', 'student_id' => (string) $this->student->id],
        ];
    }
}
