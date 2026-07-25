<?php

namespace App\Notifications\Support;

use App\Models\SupportTicket;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Sent to platform superadmins when a school opens a new support ticket.
 */
class SupportTicketOpened extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(protected SupportTicket $ticket) {}

    public function via($notifiable): array
    {
        return ['mail', 'database'];
    }

    public function toMail($notifiable): MailMessage
    {
        $t = $this->ticket;

        return (new MailMessage)
            ->subject("[{$t->reference}] New support ticket — {$t->subject}")
            ->greeting("Hello {$notifiable->name},")
            ->line("**{$t->school->name}** has opened a new support ticket.")
            ->line("**Subject:** {$t->subject}")
            ->line("**Category:** {$t->categoryLabel()}")
            ->line("**Priority:** " . ucfirst($t->priority))
            ->action('Open ticket', url("/superadmin/support/{$t->id}"))
            ->line('Reference: ' . $t->reference);
    }

    public function toArray($notifiable): array
    {
        return [
            'type'         => 'support',
            'title'        => "New ticket · {$this->ticket->school->name}",
            'download_url' => url("/superadmin/support/{$this->ticket->id}"),
            'ticket_id'    => $this->ticket->id,
            'reference'    => $this->ticket->reference,
        ];
    }
}
