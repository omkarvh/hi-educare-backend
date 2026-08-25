<?php

namespace App\Notifications;

use App\Channels\SmsChannel;
use App\Channels\WhatsAppChannel;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Asks an applicant to finish their own admission application on the public
 * self-fill page. Sent by a counsellor from the lead, so the family types their
 * details once instead of dictating them over the phone.
 *
 * No push channel: the recipient is a prospective parent who does not have the
 * app yet — that is the whole reason this link exists.
 *
 * @see \App\Http\Controllers\Public\ApplicationCompletionController
 */
class LeadApplicationRequestNotification extends Notification implements ShouldQueue
{
    use Queueable, \App\Traits\AppliesSchoolSmtp, \App\Traits\RendersNotificationTemplates;

    public $lead;
    public $school;
    public $settings;

    public function __construct($lead, $school)
    {
        $this->lead = $lead;
        $this->school = $school;

        $this->settings = $school->notificationSettings()
            ->whereHas('type', fn ($q) => $q->where('name', 'lead_application_request'))
            ->first();
    }

    public function via($notifiable)
    {
        $channels = [];
        if (!$this->settings) {
            return [];
        }

        if ($this->settings->send_email && $this->school->canSendEmail() && $this->lead->email) $channels[] = 'mail';
        if ($this->settings->send_sms && $this->lead->phone) $channels[] = SmsChannel::class;
        if ($this->settings->send_whatsapp && $this->lead->phone) $channels[] = WhatsAppChannel::class;

        return $channels;
    }

    protected function notificationTypeName(): string
    {
        return 'lead_application_request';
    }

    protected function templateData(): array
    {
        return [
            'student_name'      => $this->lead->student_name,
            'application_no'    => $this->lead->application_no,
            'link'              => $this->link(),
            'school_name'       => $this->school->name,
            'school_short_name' => $this->school->short_name,
        ];
    }

    public function link(): string
    {
        return route('public.admission.complete', $this->school->slug);
    }

    public function toMail($notifiable)
    {
        $this->applySchoolSmtp($this->school);

        if ($templated = $this->templatedMailMessage()) {
            return $templated;
        }

        return (new MailMessage)
            ->subject('Complete your admission application — ' . $this->school->name)
            ->greeting('Hello,')
            ->line("We still need a few details to process the admission application for {$this->lead->student_name}.")
            ->line("Your application number is {$this->lead->application_no}.")
            ->action('Complete the application', $this->link())
            ->line('You will be asked for your application number and the mobile number you applied with. You can save partially and come back later.');
    }

    public function toSms($notifiable)
    {
        if ($t = $this->renderTemplate('sms')) {
            return ['to' => $this->lead->phone, 'message' => $t->body, 'dlt_template_id' => $t->dltTemplateId(), 'school' => $this->school];
        }

        return [
            'to' => $this->lead->phone,
            'message' => "Complete the admission application for {$this->lead->student_name} at {$this->link()} (App. No. {$this->lead->application_no}) - {$this->school->short_name}",
        ];
    }

    public function toWhatsApp($notifiable)
    {
        if ($t = $this->renderTemplate('whatsapp')) {
            return ['school' => $this->school, 'to' => $this->lead->phone, 'message' => $t->body];
        }

        return [
            'school' => $this->school,
            'to' => $this->lead->phone,
            'message' => "📝 *Admission Application*\n\nWe still need a few details for *{$this->lead->student_name}*.\n\nComplete it here: {$this->link()}\nApplication No: *{$this->lead->application_no}*\n\nYou'll need the mobile number you applied with.\n\n- {$this->school->name}",
        ];
    }
}
