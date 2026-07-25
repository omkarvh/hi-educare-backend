<?php

namespace App\Notifications;

// 1. USE THE GENERIC SMS CHANNEL
use App\Channels\SmsChannel;
use App\Channels\FcmChannel;
use App\Models\Notice;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Contracts\Queue\ShouldQueue;

class NewNoticeNotification extends Notification implements ShouldQueue
{
    use Queueable, \App\Traits\AppliesSchoolSmtp;
    public $notice;
    public $school;

    public function __construct(Notice $notice)
    {
        $this->notice = $notice;
        $this->school = $notice->school;
    }

    /**
     * Get the notification's delivery channels.
     */
    public function via(object $notifiable): array
    {
        // 'database' persists the notice for the in-app Notification Center.
        // Mail/SMS are bulk (every targeted parent), so they respect the
        // school's channel availability (own gateway or superadmin flag).
        $channels = ['database'];

        if ($this->school->canSendEmail()) {
            $channels[] = 'mail';
        }

        if ($this->school->canSendSms()) {
            $channels[] = SmsChannel::class;
        }

        if ($this->school->fcm_enabled) {
            $channels[] = FcmChannel::class;
        }

        return $channels;
    }

    /**
     * Stored representation for the in-app Notification Center (database channel).
     */
    public function toArray(object $notifiable): array
    {
        return [
            'type'      => 'new_notice',
            'title'     => 'New Notice: ' . $this->notice->title,
            'body'      => \Illuminate\Support\Str::limit(strip_tags($this->notice->content), 140),
            'icon'      => 'campaign',
            'notice_id' => $this->notice->id,
        ];
    }

    /**
     * Get the mail representation of the notification.
     */
    public function toMail(object $notifiable): MailMessage
    {
        // Re-apply school-specific SMTP settings
        $this->applySchoolSmtp($this->school);

        return (new MailMessage)
            ->subject('New Notice Published: ' . $this->notice->title)
            ->greeting('Hello,')
            ->line('A new notice has been published on the school notice board.')
            ->line('**Title:** ' . $this->notice->title)
            ->line('**Published On:** ' . \Carbon\Carbon::parse($this->notice->published_at)->format('d M, Y'))
            ->action('View Notice on Dashboard', url('/dashboard'))
            ->line('Thank you for your attention.');
    }

    /**
     * 3. GET THE SMS REPRESENTATION OF THE NOTIFICATION.
     *
     * This method is now named toSms() and returns an array
     * to be compatible with your generic SmsChannel.
     *
     * @param  mixed  $notifiable
     * @return array
     */
    public function toSms($notifiable): array
    {
        // The message content remains the same.
        $schoolName = $this->notice->school->name ?? 'School';
        $message = "{$schoolName} Notice: {$this->notice->title}. Please check the dashboard for details.";

        // Return the data in the format your SmsChannel expects.
        // It's assumed the notifiable User object has a 'phone' attribute.
        return [
            'to' => $notifiable->phone,
            'message' => $message,
        ];
    }

    /**
     * Get the FCM representation.
     */
    public function toFcm($notifiable)
    {
        return [
            'school' => $this->school,
            'title' => "📣 New Notice: {$this->notice->title}",
            'body' => "A new notice has been published. Please check the dashboard.",
            'data' => [
                'type' => 'new_notice',
                'notice_id' => (string) $this->notice->id
            ]
        ];
    }
}
