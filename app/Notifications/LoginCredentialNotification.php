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

class LoginCredentialNotification extends Notification implements ShouldQueue
{
    use Queueable, \App\Traits\AppliesSchoolSmtp, \App\Traits\RendersNotificationTemplates;

    public $credentials;
    public $student;
    public $school;
    public $channel;

    /**
     * Create a new notification instance.
     *
     * @param object $student The student model
     * @param array $credentials Array containing 'student' and 'parent' credential arrays
     * @param string|null $channel Specific channel to use (email, sms, whatsapp)
     */
    public function __construct($student, $credentials, $channel = null)
    {
        $this->student = $student;
        $this->credentials = $credentials;
        $this->school = $student->school;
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
        $schoolId = $this->student->school_id;
        $school = $this->student->school;

        // Fetch the notification type ID for 'login_credential'
        // We ensure it is active at the platform level
        $type = NotificationType::where('name', 'login_credential')->where('is_active', true)->first();

        if (!$type) {
            return []; // Type not found, do nothing
        }

        // Check school settings for this type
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

        $message = (new MailMessage)
            ->subject('Welcome to ' . $this->student->school->name . ' - Admission Successful')
            ->greeting('Hello ' . $this->student->guardian_name . ',')
            ->line('Your child ' . $this->student->full_name . ' has been successfully admitted.')
            ->line('Here are the login details for our school portal:');

        if (isset($this->credentials['student'])) {
            $message->line('--- Student Login ---')
                ->line('Username: ' . $this->credentials['student']['username'])
                ->line('Password: ' . $this->credentials['student']['password']);
        }

        if (isset($this->credentials['parent'])) {
            $message->line('--- Parent Login ---')
                ->line('Username: ' . $this->credentials['parent']['username'])
                ->line('Password: ' . $this->credentials['parent']['password']);
        }

        $message->action('Login Now', url('/login'))
            ->line('Please keep these credentials safe.');

        return $message;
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
        $lines = [];
        if (isset($this->credentials['student'])) {
            $lines[] = 'Student — User: ' . $this->credentials['student']['username'] . ' / Pass: ' . $this->credentials['student']['password'];
        }
        if (isset($this->credentials['parent'])) {
            $lines[] = 'Parent — User: ' . $this->credentials['parent']['username'] . ' / Pass: ' . $this->credentials['parent']['password'];
        }

        return [
            'recipient_name'    => $this->student->guardian_name ?? 'Parent',
            'credentials'       => implode("\n", $lines),
            'login_url'         => url('/login'),
            'school_name'       => $this->school->name,
            'school_short_name' => $this->school->short_name,
        ];
    }

    /**
     * Get the SMS representation of the notification.
     *
     * @param  mixed  $notifiable
     * @return array
     */
    public function toSms($notifiable)
    {
        // Try to find a valid phone number
        $phoneNumber = $this->student->guardian_phone ?? $this->student->father_phone ?? $this->student->mother_phone;

        if (!$phoneNumber) {
            return [];
        }

        if ($t = $this->renderTemplate('sms')) {
            return ['to' => $phoneNumber, 'message' => $t->body, 'dlt_template_id' => $t->dltTemplateId(), 'school' => $this->school];
        }

        $msg = "Welcome to " . substr($this->student->school->name, 0, 20) . ". ";
        $msg .= "Admission Successful for " . $this->student->first_name . ". ";

        if (isset($this->credentials['student'])) {
            $msg .= "Student Login: " . $this->credentials['student']['username'] . " / " . $this->credentials['student']['password'] . ". ";
        }
        if (isset($this->credentials['parent'])) {
            $msg .= "Parent Login: " . $this->credentials['parent']['username'] . " / " . $this->credentials['parent']['password'] . ". ";
        }

        $msg .= "Login: " . url('/login');

        return [
            'to' => $phoneNumber,
            'message' => $msg
        ];
    }

    /**
     * Get the WhatsApp representation of the notification.
     *
     * @param  mixed  $notifiable
     * @return array
     */
    public function toWhatsApp($notifiable)
    {
        $phoneNumber = $this->student->guardian_phone ?? $this->student->father_phone;

        if (!$phoneNumber) {
            return [];
        }

        if ($t = $this->renderTemplate('whatsapp')) {
            return ['to' => $phoneNumber, 'message' => $t->body, 'school' => $this->student->school];
        }

        $msg = "*Admission Successful*\n";
        $msg .= "Welcome to *" . $this->student->school->name . "*\n\n";
        $msg .= "Student: " . $this->student->full_name . "\n";
        $msg .= "Admn No: " . $this->student->admission_no . "\n\n";

        $msg .= "*Login Credentials:*\n";
        if (isset($this->credentials['student'])) {
            $msg .= "👤 *Student*\nUser: " . $this->credentials['student']['username'] . "\nPass: " . $this->credentials['student']['password'] . "\n\n";
        }
        if (isset($this->credentials['parent'])) {
            $msg .= "👨‍👩‍👧 *Parent*\nUser: " . $this->credentials['parent']['username'] . "\nPass: " . $this->credentials['parent']['password'] . "\n\n";
        }

        $msg .= "Login here: " . url('/login');

        return [
            'to' => $phoneNumber,
            'message' => $msg,
            'school' => $this->student->school
        ];
    }
}
