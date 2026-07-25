<?php

namespace App\Services\Support;

use App\Models\SupportTicket;
use App\Models\SupportTicketMessage;
use App\Models\User;
use App\Notifications\Support\SupportTicketOpened;
use App\Notifications\Support\SupportTicketReplied;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Shared support-desk logic used by both the school (tenant) and superadmin
 * (platform) controllers: posting messages, flipping unread counters + status,
 * attachment storage, and routing notifications to the right audience.
 */
class SupportTicketService
{
    /** Private disk directory for ticket attachments. */
    private const DISK = 'local';

    /**
     * Add a message to a ticket and update its unread counters, status and
     * last-reply markers. $authorType is 'school' or 'superadmin'.
     */
    public function postMessage(
        SupportTicket $ticket,
        User $author,
        string $authorType,
        string $body,
        ?UploadedFile $attachment = null
    ): SupportTicketMessage {
        $message = new SupportTicketMessage([
            'user_id'     => $author->id,
            'author_type' => $authorType,
            'body'        => $body,
        ]);

        if ($attachment) {
            $stored = $this->storeAttachment($ticket, $attachment);
            $message->attachment_path = $stored['path'];
            $message->attachment_name = $stored['name'];
        }

        $ticket->messages()->save($message);

        $ticket->last_reply_at = now();
        $ticket->last_reply_by = $authorType;

        if ($authorType === 'school') {
            $ticket->increment('admin_unread');
            // A reply on a resolved/closed ticket reopens it for the platform.
            if (in_array($ticket->status, ['resolved', 'closed'], true)) {
                $ticket->status      = 'open';
                $ticket->resolved_at = null;
                $ticket->closed_at   = null;
            }
        } else {
            $ticket->increment('school_unread');
            // First platform response moves an untouched ticket into progress.
            if ($ticket->status === 'open') {
                $ticket->status = 'in_progress';
            }
        }

        $ticket->save();

        return $message;
    }

    /**
     * Store an uploaded attachment on the private disk, namespaced by ticket.
     * Returns ['path' => relative, 'name' => original].
     */
    public function storeAttachment(SupportTicket $ticket, UploadedFile $file): array
    {
        $safe = Str::random(24) . '.' . $file->getClientOriginalExtension();
        $path = $file->storeAs("support-tickets/{$ticket->id}", $safe, self::DISK);

        return [
            'path' => $path,
            'name' => $file->getClientOriginalName(),
        ];
    }

    public function disk()
    {
        return Storage::disk(self::DISK);
    }

    // ── Notification routing ─────────────────────────────────────────────────

    /** Root platform superadmins (excludes restricted group/branch admins). */
    public function platformRecipients()
    {
        return User::query()
            ->where('user_type', 'superadmin')
            ->where(function ($q) {
                $q->where('is_restricted_admin', false)->orWhereNull('is_restricted_admin');
            })
            ->get();
    }

    /** The school-side people to notify for a ticket (opener, else its admins). */
    public function schoolRecipients(SupportTicket $ticket)
    {
        if ($ticket->user) {
            return collect([$ticket->user]);
        }

        return User::withoutGlobalScopes()
            ->where('school_id', $ticket->school_id)
            ->where('user_type', 'school_admin')
            ->get();
    }

    public function notifyOpened(SupportTicket $ticket): void
    {
        Notification::send($this->platformRecipients(), new SupportTicketOpened($ticket));
    }

    public function notifyReplied(SupportTicket $ticket, string $authorType, string $preview, ?string $replierName): void
    {
        $recipients = $authorType === 'school'
            ? $this->platformRecipients()
            : $this->schoolRecipients($ticket);

        Notification::send($recipients, new SupportTicketReplied($ticket, $preview, $replierName));
    }
}
