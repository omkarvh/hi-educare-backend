<?php

declare(strict_types=1);

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Tells the admin their whole-class admit card PDF finished rendering.
 *
 * Database channel only, deliberately — the panel runs with a sync queue on many
 * installs, and a dead SMTP host there turns every notification into a stack
 * trace in the log. Same call BulkMarksheetReadyNotification makes.
 */
class BulkAdmitCardReadyNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        private readonly string $examName,
        private readonly string $className,
        private readonly int $studentCount,
        private readonly int $skippedCount,
        private readonly string $downloadUrl,
    ) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return [
            'title'        => '🎫 Bulk Admit Cards Ready',
            'message'      => $this->summary(),
            'download_url' => $this->downloadUrl,
            'type'         => 'bulk_admit_card_ready',
        ];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject("🎫 Bulk Admit Cards Ready — {$this->examName}")
            ->greeting("Hello {$notifiable->name},")
            ->line($this->summary())
            ->action('Download PDF', $this->downloadUrl)
            ->line('This download link is available for 24 hours.')
            ->salutation('— School Management System');
    }

    /**
     * Locked students are counted, not hidden: an admin who asked for 60 cards and
     * got 54 needs to know why without opening the PDF and counting.
     */
    private function summary(): string
    {
        $line = "Admit cards for '{$this->examName}' ({$this->className}) are ready — {$this->studentCount} "
            . ($this->studentCount === 1 ? 'card' : 'cards') . '.';

        if ($this->skippedCount > 0) {
            $line .= " {$this->skippedCount} student"
                . ($this->skippedCount === 1 ? ' was' : 's were')
                . ' skipped (not released, fee dues, or on hold).';
        }

        return $line;
    }
}
