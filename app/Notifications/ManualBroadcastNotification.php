<?php

namespace App\Notifications;

use App\Models\Broadcast;
use App\Models\Student;
use App\Models\User;
use App\Channels\SmsChannel;
use App\Channels\WhatsAppChannel;
use App\Channels\FcmChannel;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Support\Str;

class ManualBroadcastNotification extends Notification implements ShouldQueue
{
    use Queueable, \App\Traits\AppliesSchoolSmtp;

    public $broadcast;
    public $school;

    public function __construct(Broadcast $broadcast)
    {
        $this->broadcast = $broadcast;
        $this->school = $broadcast->school;
    }

    public function via($notifiable): array
    {
        // 'database' always persists the broadcast for the in-app Notification
        // Center, regardless of which external delivery channels were selected.
        $channels = ['database'];
        $selected = $this->broadcast->channels ?? ['mail'];

        if (in_array('mail', $selected) && $this->school->canSendEmail()) $channels[] = 'mail';
        if (in_array('sms', $selected) && $this->school->canSendSms()) $channels[] = SmsChannel::class;
        if (in_array('whatsapp', $selected)) $channels[] = WhatsAppChannel::class;
        if (in_array('push', $selected) && $this->school->fcm_enabled) $channels[] = FcmChannel::class;

        return $channels;
    }

    /**
     * Stored representation for the in-app Notification Center (database channel).
     */
    public function toArray($notifiable): array
    {
        $content = $this->parseVariables($notifiable, strip_tags($this->broadcast->body));

        return [
            'type'         => 'manual_broadcast',
            'title'        => $this->parseVariables($notifiable, $this->broadcast->subject),
            'body'         => \Illuminate\Support\Str::limit($content, 140),
            'icon'         => 'broadcast',
            'broadcast_id' => $this->broadcast->id,
        ];
    }

    public function toMail($notifiable): MailMessage
    {
        // Re-apply school-specific SMTP settings
        $this->applySchoolSmtp($this->school);

        $body = $this->parseVariables($notifiable, $this->broadcast->body);

        // Add Tracking Pixel
        $trackingUrl = route('broadcast.track.open', [
            'broadcast' => $this->broadcast->id,
            'user' => $notifiable->id
        ]);
        $pixel = '<img src="' . $trackingUrl . '" width="1" height="1" style="display:none !important;" />';
        $body .= $pixel;

        return (new MailMessage)
            ->subject($this->broadcast->subject)
            ->greeting('Dear Recipient,')
            ->line(\Illuminate\Mail\Markdown::parse($body));
    }

    public function toSms($notifiable)
    {
        $phone = $notifiable->routeNotificationForSms($this);
        $content = strip_tags($this->broadcast->body); // SMS cannot have HTML
        $content = $this->parseVariables($notifiable, $content);

        return [
            'to' => $phone,
            'message' => $content
        ];
    }

    public function toWhatsApp($notifiable)
    {
        $phone = $notifiable->routeNotificationForSms($this);
        $content = $this->parseVariables($notifiable, $this->broadcast->body);
        // Basic HTML to Markdown conversion for WhatsApp could be added here if needed, 
        // but often WhatsApp messages are sent as plain text or simple markdown.
        $content = strip_tags(str_replace(['<p>', '</p>', '<br>', '<br/>'], ["", "\n", "\n", "\n"], $content));

        return [
            'school' => $this->school,
            'to' => $phone,
            'message' => $content
        ];
    }

    public function toFcm($notifiable)
    {
        $content = strip_tags($this->broadcast->body); 
        $content = $this->parseVariables($notifiable, $content);

        return [
            'school' => $this->school,
            'title' => $this->parseVariables($notifiable, $this->broadcast->subject),
            'body' => substr($content, 0, 150) . (strlen($content) > 150 ? '...' : ''),
            'data' => [
                'type' => 'manual_broadcast',
                'broadcast_id' => (string) $this->broadcast->id
            ]
        ];
    }

    /**
     * Parse dynamic placeholders.
     */
    protected function parseVariables($notifiable, $content)
    {
        $variables = [
            '[school_name]' => $this->school->name,
            '[date]' => now()->format('d M, Y'),
            '[recipient_name]' => $notifiable->name,
        ];

        // If it's a parent, try to get student details
        if ($notifiable->user_type === 'parent') {
            $student = $notifiable->children()->first();
            if ($student) {
                $variables['[student_name]'] = $student->first_name . ' ' . $student->last_name;
                $variables['[parent_name]'] = $notifiable->name;
                $variables['[admission_no]'] = $student->admission_no;
                $variables['[class]'] = $student->currentSession->schoolClass->name ?? '';
                $variables['[section]'] = $student->currentSession->section->name ?? '';
            } else {
                $variables['[student_name]'] = 'Student';
                $variables['[parent_name]'] = $notifiable->name;
                $variables['[admission_no]'] = 'N/A';
            }
        } else {
            // Fallbacks for staff or missing student relation
            $variables['[student_name]'] = 'Student';
            $variables['[parent_name]'] = $notifiable->name;
            $variables['[admission_no]'] = 'N/A';
        }

        return str_replace(array_keys($variables), array_values($variables), $content);
    }
}
