<?php

namespace App\Notifications\SuperAdmin;

use App\Channels\SmsChannel;
use App\Channels\TelegramChannel;
use App\Channels\WhatsAppChannel;
use App\Models\School;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class SchoolRegisteredNotification extends Notification implements ShouldQueue
{
    use Queueable;

    protected School $school;
    protected string $plainPassword;

    public function __construct(School $school, string $plainPassword = '')
    {
        $this->school = $school;
        $this->plainPassword = $plainPassword;
    }

    public function via($notifiable): array
    {
        $channels = ['mail'];
        $settings = \App\Models\Setting::whereIn('key', [
            'reg_enable_sms_notification',
            'reg_enable_whatsapp_notification'
        ])->pluck('value', 'key');

        if (($settings['reg_enable_sms_notification'] ?? '0') == '1') {
            $channels[] = SmsChannel::class;
        }

        if (($settings['reg_enable_whatsapp_notification'] ?? '0') == '1') {
            $channels[] = WhatsAppChannel::class;
        }

        // Telegram is always included — TelegramChannel checks routing internally
        $channels[] = TelegramChannel::class;

        return $channels;
    }

    public function toMail($notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Welcome to Our Platform!')
            ->greeting("Hello {$notifiable->name},")
            ->line("Congratulations! Your school **{$this->school->name}** has been successfully registered.")
            ->line("You can now log in to your dashboard to manage your school.")
            ->action('Login to Dashboard', url('/login'))
            ->line('Thank you for choosing our platform!');
    }

    public function toSms($notifiable): array
    {
        return [
            'to' => $this->school->phone,
            'message' => "Welcome to Our Platform! Your school {$this->school->name} is registered. Login at " . url('/login'),
        ];
    }

    public function toWhatsApp($notifiable): array
    {
        return [
            'to' => $this->school->phone,
            'message' => "*Welcome to Our Platform!*\n\nYour school *{$this->school->name}* has been successfully registered.\n\nLogin here: " . url('/login'),
            'school' => $this->school,
            'platform_fallback' => true
        ];
    }

    /**
     * Telegram representation for superadmin alerts.
     */
    public function toTelegram($notifiable): string
    {
        $planName = $this->school->plan->name ?? 'N/A';

        return "🏫 <b>New School Registered</b>\n\n"
            . "📌 <b>School:</b> {$this->school->name}\n"
            . "📧 <b>Email:</b> {$this->school->email}\n"
            . "📞 <b>Phone:</b> " . ($this->school->phone ?? 'N/A') . "\n"
            . "📋 <b>Plan:</b> {$planName}\n"
            . "🕐 <b>Time:</b> " . now()->format('d M Y, h:i A') . "\n\n"
            . "🔗 " . url('/superadmin/schools/' . $this->school->id);
    }
}

