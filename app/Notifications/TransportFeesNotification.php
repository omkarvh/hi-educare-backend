<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use App\Channels\SmsChannel;
use App\Channels\WhatsAppChannel;
use App\Channels\FcmChannel;
use App\Models\Student;

/**
 * Parent-facing alert that a transport fee has been assigned for the student
 * (raised when a student is assigned to a route/stop with a fare > 0).
 * Template-driven (sms/whatsapp/push) with a legacy hardcoded fallback.
 */
class TransportFeesNotification extends Notification implements ShouldQueue
{
    use Queueable, \App\Traits\AppliesSchoolSmtp, \App\Traits\RendersNotificationTemplates;

    public $student;
    public $school;
    public $settings;
    public string $routeName;
    public string $stopName;
    public float $amount;
    public string $currency;

    public function __construct(Student $student, string $routeName, string $stopName, float $amount, string $currency)
    {
        $this->student   = $student;
        $this->routeName = $routeName;
        $this->stopName  = $stopName;
        $this->amount    = $amount;
        $this->currency  = $currency;
        $this->school    = $student->school;

        $this->settings = $this->school?->notificationSettings()
            ->whereHas('type', fn($q) => $q->where('name', 'transport_fees'))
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
        return 'transport_fees';
    }

    protected function templateData(): array
    {
        return [
            'student_name'      => $this->student->first_name,
            'route_name'        => $this->routeName,
            'stop_name'         => $this->stopName,
            'amount'            => number_format($this->amount, 2),
            'currency'          => $this->currency,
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
            ->subject('Transport Fee Assigned')
            ->greeting('Dear Parent,')
            ->line("A transport fee has been assigned for {$this->student->first_name}.")
            ->line('**Route:** ' . $this->routeName)
            ->line('**Stop:** ' . $this->stopName)
            ->line('**Fee:** ' . $this->currency . number_format($this->amount, 2) . ' / month')
            ->line('Please log in to the portal for payment details.');
    }

    public function toSms($notifiable)
    {
        if ($t = $this->renderTemplate('sms')) {
            return ['to' => $this->student->father_phone, 'message' => $t->body, 'dlt_template_id' => $t->dltTemplateId(), 'school' => $this->school];
        }

        $msg = "Transport Fee: {$this->currency}" . number_format($this->amount, 2) . "/month assigned for {$this->student->first_name} ({$this->routeName}). - {$this->school->short_name}";

        return ['to' => $this->student->father_phone, 'message' => $msg, 'school' => $this->school];
    }

    public function toWhatsApp($notifiable)
    {
        if ($t = $this->renderTemplate('whatsapp')) {
            return ['school' => $this->school, 'to' => $this->student->father_phone, 'message' => $t->body];
        }

        $msg = "🚌 *Transport Fee Assigned*\n\n"
            . "Dear Parent,\n"
            . "A transport fee has been assigned for *{$this->student->first_name}*.\n\n"
            . "🛣️ *Route:* {$this->routeName}\n"
            . "📍 *Stop:* {$this->stopName}\n"
            . "💰 *Fee:* {$this->currency}" . number_format($this->amount, 2) . " / month\n\n"
            . "Please check the portal for payment details.\n"
            . "- {$this->school->name}";

        return ['school' => $this->school, 'to' => $this->student->father_phone, 'message' => $msg];
    }

    public function toFcm($notifiable)
    {
        if ($t = $this->renderTemplate('push')) {
            return [
                'school' => $this->school,
                'title'  => $t->subject ?: '🚌 Transport Fee Assigned',
                'body'   => $t->body,
                'data'   => ['type' => 'transport_fees', 'student_id' => (string) $this->student->id],
            ];
        }

        return [
            'school' => $this->school,
            'title'  => '🚌 Transport Fee Assigned',
            'body'   => "{$this->currency}" . number_format($this->amount, 2) . "/month for {$this->student->first_name} ({$this->routeName}).",
            'data'   => ['type' => 'transport_fees', 'student_id' => (string) $this->student->id],
        ];
    }
}
