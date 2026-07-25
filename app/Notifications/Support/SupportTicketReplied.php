<?php

namespace App\Notifications\Support;

use App\Models\SupportTicket;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Sent to the "other party" when a support ticket gets a reply:
 *  - superadmin replies  → the school user who opened the ticket is notified
 *  - school replies      → platform superadmins are notified
 *
 * The audience is derived from the notifiable's user_type so one class serves
 * both directions and deep-links to the correct panel.
 */
class SupportTicketReplied extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        protected SupportTicket $ticket,
        protected string $replyPreview = '',
        protected ?string $replierName = null,
    ) {}

    public function via($notifiable): array
    {
        return ['mail', 'database'];
    }

    protected function forSuperadmin($notifiable): bool
    {
        return ($notifiable->user_type ?? null) === 'superadmin';
    }

    protected function url($notifiable): string
    {
        return $this->forSuperadmin($notifiable)
            ? url("/superadmin/support/{$this->ticket->id}")
            : url("/school/support/{$this->ticket->id}");
    }

    public function toMail($notifiable): MailMessage
    {
        $t    = $this->ticket;
        $from = $this->replierName ?: ($this->forSuperadmin($notifiable) ? 'The school' : 'Support team');

        $mail = (new MailMessage)
            ->subject("[{$t->reference}] New reply — {$t->subject}")
            ->greeting("Hello {$notifiable->name},")
            ->line("{$from} replied to support ticket **{$t->reference}**.");

        if ($this->replyPreview !== '') {
            $mail->line('"' . \Illuminate\Support\Str::limit($this->replyPreview, 240) . '"');
        }

        return $mail
            ->action('View conversation', $this->url($notifiable))
            ->line("Subject: {$t->subject}");
    }

    public function toArray($notifiable): array
    {
        $t = $this->ticket;

        return [
            'type'         => 'support',
            'title'        => "Reply · {$t->reference}",
            'download_url' => $this->url($notifiable),
            'ticket_id'    => $t->id,
            'reference'    => $t->reference,
        ];
    }
}
