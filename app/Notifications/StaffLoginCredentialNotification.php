<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use App\Channels\SmsChannel;
use App\Channels\WhatsAppChannel;
use App\Models\NotificationType;
use App\Models\SchoolNotificationSetting;
use Illuminate\Support\Facades\Log;

class StaffLoginCredentialNotification extends Notification implements ShouldQueue
{
    use Queueable, \App\Traits\AppliesSchoolSmtp, \App\Traits\RendersNotificationTemplates;

    public $staff;
    public $password;
    public $school;
    public $channel;

    /**
     * Create a new notification instance.
     *
     * @param object $staff The staff model
     * @param string $password The plain text password (if available) or generic message
     * @param string|null $channel Specific channel to use (email, sms, whatsapp)
     */
    public function __construct($staff, $password = '********', $channel = null)
    {
        $this->staff = $staff;
        $this->password = $password;
        $this->school = $staff->school;
        $this->channel = $channel;
    }

    /**
     * Get the notification's delivery channels.
     *
     * @param  mixed  $notifiable
     * @return array
     */
    public function via($notifiable)
    {
        // If a specific channel is requested, use only that (if enabled)
        if ($this->channel) {
            if ($this->channel === 'email') return ['mail'];
            if ($this->channel === 'sms' && $this->school->canSendSms()) return [SmsChannel::class];
            if ($this->channel === 'whatsapp' && $this->school->whatsapp_enabled) return [WhatsAppChannel::class];
            if ($this->channel === 'all') {
                // Fall through to default logic below
            } else {
                return []; // Invalid specific channel
            }
        }

        $channels = [];
        $schoolId = $this->staff->school_id;
        $school = $this->staff->school;

        $type = NotificationType::where('name', 'login_credential')->where('is_active', true)->first();

        if (!$type) {
            return []; // Feature disabled by Superadmin
        }

        $setting = SchoolNotificationSetting::where('school_id', $schoolId)
            ->where('notification_type_id', $type->id)
            ->first();

        if ($setting) {
            if ($setting->send_email) {
                $channels[] = 'mail';
            }
            if ($setting->send_sms && $school->canSendSms()) {
                $channels[] = SmsChannel::class;
            }
            if ($setting->send_whatsapp && $school->whatsapp_enabled) {
                $channels[] = WhatsAppChannel::class;
            }
        } else {
            // Default to mail for critical credentials
            $channels[] = 'mail';
        }

        return $channels;
    }

    /**
     * Get the mail representation of the notification.
     *
     * @param  mixed  $notifiable
     * @return \Illuminate\Notifications\Messages\MailMessage
     */
    public function toMail($notifiable)
    {
        // Re-apply school-specific SMTP settings for background queue
        $this->applySchoolSmtp($this->school);

        // Superadmin-editable email template (platform default) takes over when active.
        if ($templated = $this->templatedMailMessage()) {
            return $templated;
        }

        return (new MailMessage)
            ->subject('Login Credentials - ' . $this->staff->school->name)
            ->greeting('Hello ' . $this->staff->user->name . ',')
            ->line('Your staff account has been updated or created in our school portal.')
            ->line('Role: ' . $this->staff->user->roles->first()->name)
            ->line('Username/Email: ' . $this->staff->user->email)
            ->line('Password: ' . $this->password)
            ->action('Login to Portal', url('/login'))
            ->line('Please change your password after logging in for security.');
    }

    /**
     * The notification type name used by the template renderer.
     */
    protected function notificationTypeName(): string
    {
        return 'login_credential';
    }

    /**
     * Template variable data for the template renderer.
     */
    protected function templateData(): array
    {
        return [
            'recipient_name'    => $this->staff->user->name ?? 'Staff',
            'credentials'       => "User: " . $this->staff->user->email . "\nPass: " . $this->password,
            'login_url'         => url('/login'),
            'school_name'       => $this->school->name,
            'school_short_name' => $this->school->short_name,
        ];
    }

    /**
     * Get the SMS representation of the notification.
     */
    public function toSms($notifiable)
    {
        $phoneNumber = $this->staff->phone;

        if (!$phoneNumber) {
            return [];
        }

        if ($t = $this->renderTemplate('sms')) {
            return ['to' => $phoneNumber, 'message' => $t->body, 'dlt_template_id' => $t->dltTemplateId(), 'school' => $this->school];
        }

        $msg = "Login for " . substr($this->staff->school->name, 0, 15) . ": ";
        $msg .= "User: " . $this->staff->user->email . " ";
        $msg .= "Pass: " . $this->password;

        return [
            'to' => $phoneNumber,
            'message' => $msg
        ];
    }

    /**
     * Get the WhatsApp representation of the notification.
     */
    public function toWhatsApp($notifiable)
    {
        $phoneNumber = $this->staff->phone;

        if (!$phoneNumber) {
            return [];
        }

        if ($t = $this->renderTemplate('whatsapp')) {
            return ['to' => $phoneNumber, 'message' => $t->body, 'school' => $this->school];
        }

        $msg = "*Login Credentials - " . $this->staff->school->name . "*\n\n";
        $msg .= "👤 *Name:* " . $this->staff->user->name . "\n";
        $msg .= "🔑 *User:* " . $this->staff->user->email . "\n";
        $msg .= "🔒 *Pass:* " . $this->password . "\n\n";
        $msg .= "Login here: " . url('/login');

        return [
            'to' => $phoneNumber,
            'message' => $msg,
            'school' => $this->staff->school
        ];
    }
}
