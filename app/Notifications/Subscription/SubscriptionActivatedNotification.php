<?php

namespace App\Notifications\Subscription;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use App\Channels\SmsChannel;
use App\Models\School;
use App\Models\SubscriptionOrder;

class SubscriptionActivatedNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public School $school;
    public SubscriptionOrder $order;

    /**
     * Create a new notification instance.
     */
    public function __construct(School $school, SubscriptionOrder $order)
    {
        $this->school = $school;
        $this->order = $order;
    }

    /**
     * Get the notification's delivery channels.
     */
    public function via(object $notifiable): array
    {
        $channels = ['mail', 'database'];

        // SMS/WhatsApp notification if globally enabled and school has a phone.
        $enableMulti = \App\Models\Setting::where('key', 'reg_enable_sms_notification')->value('value') == '1';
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
        $planName = $this->order->plan->name ?? 'Subscription Plan';
        $endDate = $this->school->subscription_ends_at->format('M d, Y');

        return (new MailMessage)
            ->subject("Subscription Activated: {$this->school->name}")
            ->greeting("Hello {$this->school->principal_name},")
            ->line("Great news! Your subscription for **{$this->school->name}** has been successfully activated.")
            ->line("Plan: **{$planName}**")
            ->line("Amount Paid: **{$this->order->currency} {$this->order->amount}**")
            ->line("Valid Until: **{$endDate}**")
            ->action('Go to Dashboard', url('/dashboard'))
            ->line('Thank you for choosing our platform!');
    }

    /**
     * Get the SMS representation of the notification.
     */
    public function toSms(object $notifiable): array
    {
        $planName = $this->order->plan->name ?? 'Plan';
        $amt = "{$this->order->currency} {$this->order->amount}";
        $text = "Success! Subscription for {$this->school->name} ({$planName}) is now ACTIVE. Amount: {$amt}. Valid till: " . $this->school->subscription_ends_at->format('d-m-Y');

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
            'order_id' => $this->order->id,
            'plan_name' => $this->order->plan->name ?? 'N/A',
            'amount' => $this->order->amount,
            'currency' => $this->order->currency,
            'message' => 'Subscription activated successfully.',
        ];
    }
}
