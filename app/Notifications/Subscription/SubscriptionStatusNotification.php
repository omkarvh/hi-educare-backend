<?php

namespace App\Notifications\Subscription;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use App\Channels\SmsChannel;
use App\Models\School;

class SubscriptionStatusNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public School $school;
    public string $type; // 'reminder', 'expired', 'suspended'
    public ?int $daysUntilExpiry;

    /**
     * Create a new notification instance.
     */
    public function __construct(School $school, string $type, ?int $daysUntilExpiry = null)
    {
        $this->school = $school;
        $this->type = $type;
        $this->daysUntilExpiry = $daysUntilExpiry;
    }

    /**
     * Get the notification's delivery channels.
     */
    public function via(object $notifiable): array
    {
        $channels = ['mail', 'database'];

        $enableMulti = \App\Models\Setting::where('key', 'sub_enable_multi_channel')->value('value') == '1';
        if ($enableMulti && !empty($this->school->phone)) {
            $channels[] = SmsChannel::class;
        }

        return $channels;
    }

    /**
     * Get the mail representation of the notification.
     */
    public function toMail(object $notifiable): MailMessage
    {
        $subject = match ($this->type) {
            'reminder' => "Action Required: Your subscription for {$this->school->name} expires in {$this->daysUntilExpiry} days",
            'expired' => "URGENT: Your subscription for {$this->school->name} has expired",
            'suspended' => "Access Revoked: Your account for {$this->school->name} has been suspended",
            default => "Subscription Update: {$this->school->name}",
        };

        $message = (new MailMessage)->subject($subject);

        if ($this->type === 'reminder') {
            $message->line("We wanted to remind you that your subscription for **{$this->school->name}** will expire in **{$this->daysUntilExpiry} days**.")
                ->line("To avoid any service interruption, please renew your plan as soon as possible.");
        } elseif ($this->type === 'expired') {
            $message->line("Your subscription for **{$this->school->name}** has expired.")
                ->line("You are currently in a grace period. Please renew your plan immediately to maintain access to your dashboard.");
        } elseif ($this->type === 'suspended') {
            $message->line("Your subscription for **{$this->school->name}** and the associated grace period have ended.")
                ->line("Your access has been suspended. Please renew your plan to restore access.");
        }

        return $message->action('Renew Now', route('school.subscription.index'))
            ->line('Thank you for using our platform!');
    }

    /**
     * Get the SMS representation of the notification.
     */
    public function toSms(object $notifiable): array
    {
        $text = match ($this->type) {
            'reminder' => "Reminder: Your school subscription for {$this->school->name} expires in {$this->daysUntilExpiry} days. Please renew to avoid interruption.",
            'expired' => "URGENT: Your subscription for {$this->school->name} has expired. Please renew now to maintain access.",
            'suspended' => "Access Revoked: Your school account for {$this->school->name} has been suspended due to non-renewal.",
            default => "Subscription status update for {$this->school->name}.",
        };

        return [
            'to' => $this->school->phone,
            'message' => $text
        ];
    }

    /**
     * Get the array representation of the notification.
     */
    public function toArray(object $notifiable): array
    {
        return [
            'school_id' => $this->school->id,
            'type' => $this->type,
            'days_until_expiry' => $this->daysUntilExpiry,
            'message' => "Subscription status updated to {$this->type}",
        ];
    }
}
