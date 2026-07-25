<?php

namespace App\Notifications;

use App\Channels\WhatsAppChannel;
use App\Channels\FcmChannel;
use App\Models\DueSlip;
use App\Models\School;
use App\Models\Student;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class DueSlipNotification extends Notification implements ShouldQueue
{
    use Queueable, \App\Traits\AppliesSchoolSmtp, \App\Traits\RendersNotificationTemplates;

    public Student $student;
    public DueSlip $dueSlip;
    public School $school;
    /** @var \App\Models\SchoolNotificationSetting|null */
    private $settings;

    public function __construct(Student $student, DueSlip $dueSlip, School $school)
    {
        $this->student = $student;
        $this->dueSlip = $dueSlip;
        $this->school = $school;

        $this->settings = $school->notificationSettings()
            ->whereHas('type', fn($q) => $q->where('name', 'due_slip_generated'))
            ->first();
    }

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        $channels = [];
        if (!$this->settings) {
            return [];
        }

        if ($this->settings->send_email && $this->school->canSendEmail()) {
            $channels[] = 'mail';
        }
        if ($this->settings->send_whatsapp) {
            $channels[] = WhatsAppChannel::class;
        }
        if ($this->settings->send_push && $this->school->fcm_enabled) {
            $channels[] = FcmChannel::class;
        }

        return $channels;
    }

    public function toMail(object $notifiable): MailMessage
    {
        $this->applySchoolSmtp($this->school);

        // Superadmin-editable email template (platform default) takes over when active.
        if ($templated = $this->templatedMailMessage()) {
            return $templated;
        }

        $cs = $this->school->currency_symbol ?? '₹';

        return (new MailMessage)
            ->subject("Due Slip: {$this->student->first_name} - {$this->dueSlip->month->format('F Y')}")
            ->greeting("Dear Parent/Guardian,")
            ->line("This is to inform you about the pending fee dues for **{$this->student->first_name} {$this->student->last_name}** (Admission No: {$this->student->admission_no}).")
            ->line("**Due Slip No:** {$this->dueSlip->slip_code}")
            ->line("**Month:** {$this->dueSlip->month->format('F Y')}")
            ->line("**Previous Due:** {$cs}" . number_format($this->dueSlip->previous_due, 2))
            ->line("**Current Month Due:** {$cs}" . number_format($this->dueSlip->current_month_total, 2))
            ->line("**Total Balance Due:** {$cs}" . number_format($this->dueSlip->total_balance_due, 2))
            ->line("Please clear the dues at the earliest to avoid late fee charges.")
            ->salutation("Regards,\n{$this->school->name}");
    }

    /**
     * @return array{school: School, to: string, message: string}
     */
    protected function notificationTypeName(): string
    {
        return 'due_slip_generated';
    }

    protected function templateData(): array
    {
        $cs = $this->school->currency_symbol ?? '₹';

        return [
            'student_name'        => $this->student->first_name,
            'student_full_name'   => trim($this->student->first_name . ' ' . $this->student->last_name),
            'admission_no'        => $this->student->admission_no,
            'slip_code'           => $this->dueSlip->slip_code,
            'month'               => $this->dueSlip->month->format('F Y'),
            'currency'            => $cs,
            'previous_due'        => number_format($this->dueSlip->previous_due, 2),
            'current_month_total' => number_format($this->dueSlip->current_month_total, 2),
            'total_due'           => number_format($this->dueSlip->total_balance_due, 2),
            'school_name'         => $this->school->name,
        ];
    }

    public function toWhatsApp(object $notifiable): array
    {
        if ($t = $this->renderTemplate('whatsapp')) {
            return ['school' => $this->school, 'to' => $this->student->father_phone, 'message' => $t->body];
        }

        $cs = $this->school->currency_symbol ?? '₹';

        return [
            'school' => $this->school,
            'to' => $this->student->father_phone,
            'message' => "📋 *Due Slip - {$this->dueSlip->month->format('F Y')}*\n\n"
                . "Student: *{$this->student->first_name} {$this->student->last_name}*\n"
                . "Admission No: {$this->student->admission_no}\n"
                . "Slip No: {$this->dueSlip->slip_code}\n\n"
                . "Previous Due: *{$cs}" . number_format($this->dueSlip->previous_due, 2) . "*\n"
                . "Current Month: *{$cs}" . number_format($this->dueSlip->current_month_total, 2) . "*\n"
                . "*Total Due: {$cs}" . number_format($this->dueSlip->total_balance_due, 2) . "*\n\n"
                . "Please clear the dues at the earliest.\n"
                . "- {$this->school->name}",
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
                'title' => $t->subject ?: '📋 Due Slip Generated',
                'body' => $t->body,
                'data' => [
                    'type' => 'due_slip_generated',
                    'due_slip_id' => (string) $this->dueSlip->id,
                    'student_id' => (string) $this->student->id
                ]
            ];
        }

        $cs = $this->school->currency_symbol ?? '₹';
        $due = number_format($this->dueSlip->total_balance_due, 2);

        return [
            'school' => $this->school,
            'title' => "📋 Due Slip Generated",
            'body' => "Pending dues of {$cs}{$due} for {$this->student->first_name}. Slip No: {$this->dueSlip->slip_code}.",
            'data' => [
                'type' => 'due_slip_generated',
                'due_slip_id' => (string) $this->dueSlip->id,
                'student_id' => (string) $this->student->id
            ]
        ];
    }
}
