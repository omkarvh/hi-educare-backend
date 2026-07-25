<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use App\Channels\SmsChannel;
use App\Channels\WhatsAppChannel;
use App\Channels\FcmChannel;
use App\Models\FeeDeposit;

use Illuminate\Support\Facades\Log;

class FeeSubmissionNotification extends Notification implements ShouldQueue
{
    use Queueable, \App\Traits\AppliesSchoolSmtp, \App\Traits\RendersNotificationTemplates;

    public $feeDeposit;
    public $student;
    public $school;
    public $settings;

    /**
     * Create a new notification instance.
     */
    public function __construct(FeeDeposit $feeDeposit)
    {
        $this->feeDeposit = $feeDeposit;
        // Access relationships via the feeDeposit model
        $this->student = $feeDeposit->studentFee->student;
        $this->school = $feeDeposit->school;

        // Fetch settings for 'fee_submission'
        $this->settings = $this->school->notificationSettings()
            ->whereHas('type', fn($q) => $q->where('name', 'fee_submission'))
            ->first();
    }

    /**
     * Maps this notification to its notification_types.name (template lookup key).
     */
    protected function notificationTypeName(): string
    {
        return 'fee_submission';
    }

    /**
     * Variables exposed to editable templates. Keys MUST match the placeholders
     * declared in App\Support\Notifications\TemplateVariables::for('fee_submission').
     */
    protected function templateData(): array
    {
        $session = $this->student->currentSession ?? null;

        return [
            'student_name' => $this->student->first_name,
            'amount'       => $this->feeDeposit->amount,
            'currency'     => $this->school->currency_symbol,
            'receipt_no'   => $this->feeDeposit->receipt_no,
            'payment_date' => $this->feeDeposit->payment_date->format('d M, Y'),
            'payment_mode' => $this->feeDeposit->payment_mode,
            'class'        => $session->schoolClass->name ?? '',
            'section'      => $session->section->name ?? '',
            'school_name'  => $this->school->name,
        ];
    }

    /**
     * Get the notification's delivery channels.
     */
    public function via($notifiable)
    {
        $channels = [];

        // FALLBACK: no per-type settings row yet. Gate on canSendEmail(), the
        // same check the configured path uses — mail_enabled alone is the
        // school's OWN-SMTP toggle and says nothing about whether mail may be
        // sent, so testing it here let schools with an incomplete mail_config
        // fall through onto the platform relay.
        if (!$this->settings) {
            if ($this->school?->canSendEmail()) {
                $channels[] = 'mail';
            }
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

    /**
     * Get the mail representation of the notification.
     */
    public function toMail($notifiable)
    {
        $this->applySchoolSmtp($this->school);

        // Superadmin-editable email template (platform default) takes over when active.
        if ($templated = $this->templatedMailMessage()) {
            return $templated;
        }
        $symbol = $this->school->currency_symbol;
        $className = $this->student->currentSession->schoolClass->name ?? 'N/A';
        $sectionName = $this->student->currentSession->section->name ?? 'N/A';

        return (new MailMessage)
            ->subject('Fee Receipt: Payment Successful')
            ->greeting('Dear Parent,')
            ->line("We have received a fee payment of **{$symbol}{$this->feeDeposit->amount}** for **{$this->student->first_name} {$this->student->last_name}**.")
            ->line("**Class/Sec:** {$className} - {$sectionName}")
            ->line("**Receipt No:** {$this->feeDeposit->receipt_no}")
            ->line("**Date:** " . $this->feeDeposit->payment_date->format('d M, Y'))
            // ->action('Download Receipt', route('fees.receipt', $this->feeDeposit->id)) // Assuming a public receipt route exists
            ->action('Login to View Receipt', url('/parent/login'))
            ->line('Thank you for your timely payment.')
            ->line($this->school->name);
    }

    /**
     * Get the SMS representation of the notification.
     */
    public function toSms($notifiable)
    {
        $phone = $notifiable->routeNotificationForSms($this);

        // Template path (active template exists) → otherwise legacy hardcoded.
        if ($t = $this->renderTemplate('sms')) {
            return [
                'to' => $phone,
                'message' => $t->body,
                'dlt_template_id' => $t->dltTemplateId(),
                'school' => $this->school,
            ];
        }

        $symbol = $this->school->currency_symbol;
        $msg = "Dear Parent, received Fee Amount {$symbol}{$this->feeDeposit->amount} for {$this->student->first_name}. Receipt: {$this->feeDeposit->receipt_no}. Date: {$this->feeDeposit->payment_date->format('d-m-Y')}. - {$this->school->short_name}";

        return [
            'to' => $phone,
            'message' => $msg
        ];
    }

    /**
     * Get the WhatsApp representation.
     */
    public function toWhatsApp($notifiable)
    {
        $phone = $notifiable->routeNotificationForSms($this);

        if ($t = $this->renderTemplate('whatsapp')) {
            return [
                'school' => $this->school,
                'to' => $phone,
                'message' => $t->body,
            ];
        }

        $symbol = $this->school->currency_symbol;
        $className = $this->student->currentSession->schoolClass->name ?? '';
        $sectionName = $this->student->currentSession->section->name ?? '';

        $msg = "✅ *Fee Submission Successful*\n\n"
            . "Dear Parents,\nWe have received Fees Amount *{$symbol}{$this->feeDeposit->amount}* for *{$this->student->first_name}* ({$className}-{$sectionName}).\n\n"
            . "🧾 *Receipt No:* {$this->feeDeposit->receipt_no}\n"
            . "📅 *Date:* {$this->feeDeposit->payment_date->format('d M, Y')}\n"
            . "💳 *Mode:* {$this->feeDeposit->payment_mode}\n\n"
            . "Thank you,\n"
            . "- {$this->school->name}";

        return [
            'school' => $this->school,
            'to' => $phone,
            'message' => $msg
        ];
    }

    /**
     * Get the FCM representation.
     */
    public function toFcm($notifiable)
    {
        if ($t = $this->renderTemplate('push')) {
            $title = $t->subject ?: "💸 Payment Received";
            $body = $t->body;
        } else {
            $symbol = $this->school->currency_symbol;
            $title = "💸 Payment Received";
            $body = "Received {$symbol}{$this->feeDeposit->amount} for {$this->student->first_name}.";
        }

        return [
            'school' => $this->school,
            'title' => $title,
            'body' => $body,
            'data' => [
                'type' => 'fee_submission',
                'fee_deposit_id' => (string) $this->feeDeposit->id,
                'student_id' => (string) $this->student->id
            ]
        ];
    }
}
