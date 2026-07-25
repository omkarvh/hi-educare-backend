<?php

namespace App\Http\Controllers\School;

use App\Http\Controllers\Controller;
use App\Models\SupportTicket;
use App\Models\SupportTicketMessage;
use App\Services\Support\SupportTicketService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Tenant side of the support desk. A school admin raises queries to the platform
 * here and tracks their resolution. Every query is auto-scoped to the admin's own
 * school by SupportTicket's BelongsToSchool trait, so route-model binding also
 * blocks access to any other school's ticket.
 */
class SupportTicketController extends Controller
{
    public function __construct(protected SupportTicketService $service)
    {
        // School-admin only — support to the platform is not delegated to staff.
        $this->middleware(function ($request, $next) {
            abort_unless(
                Auth::check() && Auth::user()->user_type === 'school_admin',
                403,
                'Only the school administrator can access support tickets.'
            );
            return $next($request);
        });
    }

    public function index(Request $request)
    {
        $status = $request->get('status');

        $tickets = SupportTicket::query()
            ->when($status && in_array($status, SupportTicket::STATUSES, true),
                fn ($q) => $q->where('status', $status))
            ->withCount('messages')
            ->orderByRaw("CASE WHEN status IN ('open','in_progress') THEN 0 ELSE 1 END")
            ->orderByDesc('last_reply_at')
            ->orderByDesc('created_at')
            ->paginate(15)
            ->withQueryString();

        $counts = [
            'all'    => SupportTicket::count(),
            'open'   => SupportTicket::whereIn('status', ['open', 'in_progress'])->count(),
            'closed' => SupportTicket::whereIn('status', ['resolved', 'closed'])->count(),
        ];

        return view('school.support.index', compact('tickets', 'counts', 'status'));
    }

    public function create()
    {
        return view('school.support.create', [
            'categories' => SupportTicket::CATEGORIES,
            'priorities' => SupportTicket::PRIORITIES,
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'subject'    => ['required', 'string', 'max:160'],
            'category'   => ['required', 'in:' . implode(',', array_keys(SupportTicket::CATEGORIES))],
            'priority'   => ['required', 'in:' . implode(',', SupportTicket::PRIORITIES)],
            'body'       => ['required', 'string', 'max:5000'],
            'attachment' => ['nullable', 'file', 'max:5120', 'mimes:jpg,jpeg,png,gif,pdf,doc,docx,xls,xlsx,txt,zip'],
        ]);

        // school_id is set automatically by BelongsToSchool on create.
        $ticket = SupportTicket::create([
            'user_id'       => Auth::id(),
            'reference'     => SupportTicket::nextReference(),
            'subject'       => $data['subject'],
            'category'      => $data['category'],
            'priority'      => $data['priority'],
            'status'        => 'open',
            'last_reply_at' => now(),
            'last_reply_by' => 'school',
        ]);

        $this->service->postMessage(
            $ticket,
            Auth::user(),
            'school',
            $data['body'],
            $request->file('attachment')
        );

        // postMessage() incremented admin_unread for the reply; the opening
        // message is that same reply, so the counter already reflects "1 unread".
        $this->service->notifyOpened($ticket);

        return redirect()
            ->route('school.support.show', $ticket)
            ->with('success', "Ticket {$ticket->reference} submitted. Our team will get back to you.");
    }

    public function show(SupportTicket $ticket)
    {
        $ticket->load(['messages.user']);

        // Viewing clears the school's unread badge for this ticket.
        if ($ticket->school_unread > 0) {
            $ticket->update(['school_unread' => 0]);
        }

        return view('school.support.show', compact('ticket'));
    }

    public function reply(Request $request, SupportTicket $ticket)
    {
        $data = $request->validate([
            'body'       => ['required', 'string', 'max:5000'],
            'attachment' => ['nullable', 'file', 'max:5120', 'mimes:jpg,jpeg,png,gif,pdf,doc,docx,xls,xlsx,txt,zip'],
        ]);

        $this->service->postMessage($ticket, Auth::user(), 'school', $data['body'], $request->file('attachment'));
        $this->service->notifyReplied($ticket, 'school', $data['body'], Auth::user()->name);

        return redirect()
            ->route('school.support.show', $ticket)
            ->with('success', 'Reply sent.');
    }

    public function close(SupportTicket $ticket)
    {
        $ticket->update([
            'status'    => 'closed',
            'closed_at' => now(),
        ]);

        return redirect()
            ->route('school.support.show', $ticket)
            ->with('success', 'Ticket closed. Reply any time to reopen it.');
    }

    public function attachment(SupportTicket $ticket, SupportTicketMessage $message)
    {
        // Binding $ticket is already school-scoped; ensure the message belongs to it.
        abort_unless($message->support_ticket_id === $ticket->id && $message->hasAttachment(), 404);
        abort_unless($this->service->disk()->exists($message->attachment_path), 404);

        return $this->service->disk()->download($message->attachment_path, $message->attachment_name);
    }
}
