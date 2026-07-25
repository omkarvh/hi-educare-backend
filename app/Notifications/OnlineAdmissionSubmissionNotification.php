<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use App\Channels\SmsChannel;
use App\Channels\WhatsAppChannel;
use App\Models\AdmissionEnquiry;

class OnlineAdmissionSubmissionNotification extends Notification implements ShouldQueue
{
    use Queueable, \App\Traits\AppliesSchoolSmtp, \App\Traits\RendersNotificationTemplates;

    public $enquiry;
    public $school;
    public $settings;

    public function __construct(AdmissionEnquiry $enquiry)
    {
        $this->enquiry = $enquiry;
        $this->school = $enquiry->school; // We need to add the relationship in Model first if not exists

        // Fetch settings for 'online_admission_submit'
        $this->settings = $this->school->notificationSettings()
            ->whereHas('type', fn($q) => $q->where('name', 'online_admission_submit'))
            ->first();
    }

    public function via($notifiable)
    {
        // Since $notifiable is anonymous (no user logged in), we handle logic carefully
        $channels = [];
        if (!$this->settings) return [];

        if ($this->settings->send_email && $this->enquiry->email && $this->school->canSendEmail()) $channels[] = 'mail';
        if ($this->settings->send_sms && $this->school->canSendSms()) $channels[] = SmsChannel::class;
        if ($this->settings->send_whatsapp && $this->school->whatsapp_enabled) $channels[] = WhatsAppChannel::class;

        return $channels;
    }

    public function toMail($notifiable)
    {
        // Re-apply school-specific SMTP settings
        $this->applySchoolSmtp($this->school);

        // Superadmin-editable email template (platform default) takes over when active.
        if ($templated = $this->templatedMailMessage()) {
            return $templated;
        }

        return (new MailMessage)
            ->subject('Admission Enquiry Received - ' . $this->school->name)
            ->greeting('Dear ' . $this->enquiry->parent_name . ',')
            ->line('Your admission enquiry for **' . $this->enquiry->student_name . '** has been successfully submitted.')
            ->line('**Reference No:** #' . $this->enquiry->id)
            ->line('Our admission team will contact you shortly.')
            ->line('Thank you,')
            ->line($this->school->name);
    }

    protected function notificationTypeName(): string
    {
        return 'online_admission_submit';
    }

    protected function templateData(): array
    {
        return [
            'parent_name'       => $this->enquiry->parent_name,
            'student_name'      => $this->enquiry->student_name,
            'ref_no'            => $this->enquiry->id,
            'date'              => now()->format('d M, Y'),
            'school_name'       => $this->school->name,
            'school_short_name' => $this->school->short_name,
        ];
    }

    public function toSms($notifiable)
    {
        if ($t = $this->renderTemplate('sms')) {
            return ['to' => $this->enquiry->phone, 'message' => $t->body, 'dlt_template_id' => $t->dltTemplateId(), 'school' => $this->school];
        }

        // We use the phone from the enquiry object directly since $notifiable is anonymous
        return [
            'to' => $this->enquiry->phone,
            'message' => "Dear {$this->enquiry->parent_name}, your admission form for {$this->enquiry->student_name} is submitted successfully. Ref: #{$this->enquiry->id}. - {$this->school->short_name}"
        ];
    }

    public function toWhatsApp($notifiable)
    {
        if ($t = $this->renderTemplate('whatsapp')) {
            return ['school' => $this->school, 'to' => $this->enquiry->phone, 'message' => $t->body];
        }

        return [
            'school' => $this->school,
            'to' => $this->enquiry->phone,
            'message' => "📝 *Admission Enquiry Submitted*\n\n"
                . "Dear {$this->enquiry->parent_name},\n"
                . "Your online admission enquiry for *{$this->enquiry->student_name}* has been received successfully.\n\n"
                . "📅 *Date:* " . now()->format('d M, Y') . "\n"
                . "🏫 *School:* {$this->school->name}\n\n"
                . "Our team will contact you shortly for further process."
        ];
    }
}
