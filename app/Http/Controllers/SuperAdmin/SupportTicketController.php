<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\School;
use App\Models\SupportTicket;
use App\Models\SupportTicketMessage;
use App\Services\Support\SupportTicketService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Platform side of the support desk. The superadmin triages and resolves tickets
 * raised by schools. SupportTicket's SchoolScope means a root admin sees every
 * school's tickets while a restricted (group/branch) admin sees only their own
 * schools' — no manual filtering required.
 */
class SupportTicketController extends Controller
{
    public function __construct(protected SupportTicketService $service) {}

    public function index(Request $request)
    {
        $status   = $request->get('status');
        $priority = $request->get('priority');
        $schoolId = $request->get('school_id');
        $q        = trim((string) $request->get('q'));

        $tickets = SupportTicket::query()
            ->with('school:id,name')
            ->withCount('messages')
            ->when($status && in_array($status, SupportTicket::STATUSES, true),
                fn ($qq) => $qq->where('status', $status))
            ->when($priority && in_array($priority, SupportTicket::PRIORITIES, true),
                fn ($qq) => $qq->where('priority', $priority))
            ->when($schoolId, fn ($qq) => $qq->where('school_id', $schoolId))
            ->when($q !== '', function ($qq) use ($q) {
                $qq->where(function ($w) use ($q) {
                    $w->where('subject', 'like', "%{$q}%")
                      ->orWhere('reference', 'like', "%{$q}%");
                });
            })
            ->orderByRaw("CASE WHEN status IN ('open','in_progress') THEN 0 ELSE 1 END")
            ->orderByDesc('admin_unread')
            ->orderByDesc('last_reply_at')
            ->paginate(20)
            ->withQueryString();

        $stats = [
            'open'        => SupportTicket::where('status', 'open')->count(),
            'in_progress' => SupportTicket::where('status', 'in_progress')->count(),
            'resolved'    => SupportTicket::where('status', 'resolved')->count(),
            'unread'      => SupportTicket::sum('admin_unread'),
        ];

        // Only offer the school filter to admins who oversee more than one school.
        $schools = School::orderBy('name')->get(['id', 'name']);

        return view('superadmin.support.index', compact(
            'tickets', 'stats', 'schools', 'status', 'priority', 'schoolId', 'q'
        ));
    }

    public function show(SupportTicket $ticket)
    {
        $ticket->load(['messages.user', 'school:id,name', 'user:id,name,email']);

        if ($ticket->admin_unread > 0) {
            $ticket->update(['admin_unread' => 0]);
        }

        return view('superadmin.support.show', [
            'ticket'   => $ticket,
            'statuses' => SupportTicket::STATUSES,
        ]);
    }

    public function reply(Request $request, SupportTicket $ticket)
    {
        $data = $request->validate([
            'body'       => ['required', 'string', 'max:5000'],
            'attachment' => ['nullable', 'file', 'max:5120', 'mimes:jpg,jpeg,png,gif,pdf,doc,docx,xls,xlsx,txt,zip'],
            'status'     => ['nullable', 'in:' . implode(',', SupportTicket::STATUSES)],
        ]);

        $this->service->postMessage($ticket, Auth::user(), 'superadmin', $data['body'], $request->file('attachment'));
        $this->service->notifyReplied($ticket, 'superadmin', $data['body'], Auth::user()->name);

        // Optional status change alongside the reply.
        if (! empty($data['status'])) {
            $this->applyStatus($ticket, $data['status']);
        }

        return redirect()
            ->route('superadmin.support.show', $ticket)
            ->with('success', 'Reply sent to the school.');
    }

    public function status(Request $request, SupportTicket $ticket)
    {
        $data = $request->validate([
            'status' => ['required', 'in:' . implode(',', SupportTicket::STATUSES)],
        ]);

        $this->applyStatus($ticket, $data['status']);

        return redirect()
            ->route('superadmin.support.show', $ticket)
            ->with('success', 'Ticket status updated to ' . str_replace('_', ' ', $data['status']) . '.');
    }

    protected function applyStatus(SupportTicket $ticket, string $status): void
    {
        $ticket->status      = $status;
        $ticket->resolved_at = $status === 'resolved' ? now() : ($status === 'closed' ? $ticket->resolved_at : null);
        $ticket->closed_at   = $status === 'closed' ? now() : null;
        $ticket->save();
    }

    public function attachment(SupportTicket $ticket, SupportTicketMessage $message)
    {
        abort_unless($message->support_ticket_id === $ticket->id && $message->hasAttachment(), 404);
        abort_unless($this->service->disk()->exists($message->attachment_path), 404);

        return $this->service->disk()->download($message->attachment_path, $message->attachment_name);
    }
}
