<?php

namespace App\Notifications;

use App\Channels\FcmChannel;
use App\Channels\SmsChannel;
use App\Channels\WhatsAppChannel;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Daily reminder to a lead owner (counsellor) about their due/overdue follow-up
 * tasks. Internal notification — mirrors FeeDueNotification's channel + template
 * + wallet handling so SMS/WhatsApp respect the school's comms wallet.
 */
class AdmissionFollowUpReminderNotification extends Notification implements ShouldQueue
{
    use Queueable, \App\Traits\AppliesSchoolSmtp, \App\Traits\RendersNotificationTemplates;

    public $staff;
    public $count;
    public $overdue;
    public $school;
    public $settings;

    public function __construct($staff, int $count, int $overdue, $school)
    {
        $this->staff = $staff;
        $this->count = $count;
        $this->overdue = $overdue;
        $this->school = $school;

        $this->settings = $school->notificationSettings()
            ->whereHas('type', fn ($q) => $q->where('name', 'admission_followup_due'))
            ->first();
    }

    public function via($notifiable)
    {
        $channels = [];
        if (!$this->settings) {
            return [];
        }

        if ($this->settings->send_email && $this->school->canSendEmail()) $channels[] = 'mail';
        if ($this->settings->send_sms) $channels[] = SmsChannel::class;
        if ($this->settings->send_whatsapp) $channels[] = WhatsAppChannel::class;
        if ($this->settings->send_push && $this->school->fcm_enabled) $channels[] = FcmChannel::class;

        return $channels;
    }

    protected function notificationTypeName(): string
    {
        return 'admission_followup_due';
    }

    protected function templateData(): array
    {
        return [
            'staff_name'   => optional($this->staff->user)->name ?? 'Team',
            'count'        => $this->count,
            'overdue'      => $this->overdue,
            'school_name'  => $this->school->name,
            'school_short_name' => $this->school->short_name,
        ];
    }

    private function summaryLine(): string
    {
        $line = "You have {$this->count} admission follow-up(s) due";
        if ($this->overdue > 0) {
            $line .= " ({$this->overdue} overdue)";
        }

        return $line . '.';
    }

    private function recipientPhone(): ?string
    {
        return $this->staff->phone ?? optional($this->staff->user)->phone;
    }

    public function toMail($notifiable)
    {
        $this->applySchoolSmtp($this->school);

        if ($templated = $this->templatedMailMessage()) {
            return $templated;
        }

        return (new MailMessage)
            ->subject('Admission follow-ups due today')
            ->line($this->summaryLine())
            ->action('Open follow-up inbox', url('/school/leads/tasks?mine=1'))
            ->line('Please contact these applicants today.');
    }

    public function toSms($notifiable)
    {
        if ($t = $this->renderTemplate('sms')) {
            return ['to' => $this->recipientPhone(), 'message' => $t->body, 'dlt_template_id' => $t->dltTemplateId(), 'school' => $this->school];
        }

        return [
            'to' => $this->recipientPhone(),
            'message' => $this->summaryLine() . " - {$this->school->short_name}",
        ];
    }

    public function toWhatsApp($notifiable)
    {
        if ($t = $this->renderTemplate('whatsapp')) {
            return ['school' => $this->school, 'to' => $this->recipientPhone(), 'message' => $t->body];
        }

        return [
            'school' => $this->school,
            'to' => $this->recipientPhone(),
            'message' => "🔔 *Admission Follow-ups*\n\n" . $this->summaryLine() . "\n\n- {$this->school->name}",
        ];
    }

    public function toFcm($notifiable)
    {
        if ($t = $this->renderTemplate('push')) {
            return ['school' => $this->school, 'title' => $t->subject ?: '🔔 Follow-ups due', 'body' => $t->body, 'data' => ['type' => 'admission_followup_due']];
        }

        return [
            'school' => $this->school,
            'title' => '🔔 Follow-ups due',
            'body' => $this->summaryLine(),
            'data' => ['type' => 'admission_followup_due'],
        ];
    }
}
