<?php

namespace App\Notifications;

use App\Channels\SmsChannel;
use App\Channels\WhatsAppChannel;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class LoginOtpNotification extends Notification implements ShouldQueue
{
    use Queueable, \App\Traits\AppliesSchoolSmtp;

    public string $otp;
    public $school;

    /**
     * Optional direct phone number override for registration context
     * where the user has no staff/student record yet.
     */
    public ?string $directPhone;

    public function __construct(string $otp, $school = null, ?string $directPhone = null)
    {
        $this->otp = $otp;
        $this->school = $school;
        $this->directPhone = $directPhone;
    }

    /**
     * Get the notification's delivery channels.
     * Routes to mail + WhatsApp (preferred) with SMS as fallback.
     */
    public function via(object $notifiable): array
    {
        $channels = ['mail'];

        // Determine if WhatsApp is available (school-level or platform-level)
        $school = $this->school ?? $notifiable->school;
        $hasSchoolWhatsApp = $school && $school->whatsapp_enabled;
        $hasPlatformWhatsApp = !empty(\App\Models\Setting::where('key', 'platform_whatsapp_api_key')->value('value'));

        if ($hasSchoolWhatsApp || $hasPlatformWhatsApp) {
            $channels[] = WhatsAppChannel::class;
        } else {
            // Fallback to SMS only if WhatsApp is not configured
            $channels[] = SmsChannel::class;
        }

        return $channels;
    }

    /**
     * Get the mail representation of the notification.
     */
    public function toMail(object $notifiable): MailMessage
    {
        // Re-apply school-specific SMTP settings
        $this->applySchoolSmtp($this->school ?? $notifiable->school);

        return (new MailMessage)
            ->subject('Your Login Verification Code')
            ->line('Your one-time password to log in is: ' . $this->otp)
            ->line('This code will expire in 10 minutes.')
            ->line('If you did not request this, please secure your account.');
    }

    /**
     * Get the SMS representation of the notification.
     */
    public function toSms(object $notifiable): array
    {
        return [
            'to' => $this->resolvePhoneNumber($notifiable),
            'message' => 'Your login OTP is: ' . $this->otp . ' — valid for 10 minutes.',
        ];
    }

    /**
     * Get the WhatsApp representation of the notification.
     */
    public function toWhatsApp(object $notifiable): array
    {
        $school = $this->school ?? $notifiable->school;
        $appName = $school->name ?? config('app.name');

        return [
            'to' => $this->resolvePhoneNumber($notifiable),
            'message' => "*{$appName} — Verification Code*\n\n"
                . "Your OTP is: *{$this->otp}*\n\n"
                . "This code expires in 10 minutes.\n"
                . "If you didn't request this, please ignore this message.",
            'school' => $school,
            'platform_fallback' => true,
        ];
    }

    /**
     * Resolve the phone number from all possible sources.
     * Priority: direct override → staff → student/parent → school phone
     */
    private function resolvePhoneNumber(object $notifiable): ?string
    {
        // 1. Direct phone override (passed during registration)
        if (!empty($this->directPhone)) {
            return $this->directPhone;
        }

        // 2. Staff phone
        if ($notifiable->staff && !empty($notifiable->staff->phone)) {
            return $notifiable->staff->phone;
        }

        // 3. Student/parent phone
        if ($notifiable->student) {
            return $notifiable->student->father_phone
                ?? $notifiable->student->guardian_phone
                ?? $notifiable->student->student_phone;
        }

        // 4. Parent with children
        if ($notifiable->user_type === 'parent') {
            $child = $notifiable->children()->first();
            if ($child) {
                return $child->guardian_phone
                    ?? $child->father_phone
                    ?? $child->mother_phone;
            }
        }

        // 5. School phone (registration context for school_admin)
        $school = $this->school ?? $notifiable->school;
        if ($school && !empty($school->phone)) {
            return $school->phone;
        }

        return null;
    }
}
