<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class BulkMarksheetReadyNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        private readonly string $setupName,
        private readonly string $className,
        private readonly int $studentCount,
        private readonly string $downloadUrl,
    ) {}

    public function via(object $notifiable): array
    {
        // Defaulting to database only to avoid SMTP failures with invalid admin emails
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return [
            'title'         => '📊 Bulk Marksheet Ready',
            'message'       => "The bulk marksheet PDF for '{$this->setupName}' ({$this->className}, {$this->studentCount} students) is ready.",
            'download_url'  => $this->downloadUrl,
            'type'          => 'bulk_marksheet_ready',
        ];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject("📊 Bulk Marksheet Ready — {$this->setupName}")
            ->greeting("Hello {$notifiable->name},")
            ->line("Your bulk marksheet PDF for **{$this->setupName}** has been generated successfully.")
            ->line("Class: **{$this->className}** | Students: **{$this->studentCount}**")
            ->action('Download PDF', $this->downloadUrl)
            ->line('This download link is available for 24 hours.')
            ->salutation('— School Management System');
    }
}
