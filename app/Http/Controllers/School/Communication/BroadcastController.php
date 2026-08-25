<?php

namespace App\Http\Controllers\School\Communication;

use App\Http\Controllers\Controller;
use App\Models\SchoolClass;
use App\Models\User;
use App\Models\Broadcast;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Notification;
use App\Jobs\ProcessBroadcast;
use App\Models\BroadcastLog;

class BroadcastController extends Controller
{
    use \App\Http\Controllers\Concerns\ResolvesSessionWindow;

    public function index(Request $request)
    {
        $showAll = $request->query('session') === 'all';

        // Single query with conditional counts instead of N+1 (was 4 queries × 50 rows = 200 extra queries)
        $broadcasts = Broadcast::with('sender')
            ->withCount([
                'logs as sent_count' => fn($q) => $q->where('status', 'sent'),
                'logs as delivered_count' => fn($q) => $q->where('status', 'delivered'),
                'logs as opened_count' => fn($q) => $q->where('status', 'opened'),
                'logs as failed_count' => fn($q) => $q->where('status', 'failed'),
            ])
            ->when($window = $this->sessionWindow($request), fn ($q) => $q->whereBetween('created_at', $window))
            ->latest()
            ->paginate(50)
            ->withQueryString();

        foreach ($broadcasts as $broadcast) {
            $broadcast->stats = [
                'sent' => $broadcast->sent_count,
                'delivered' => $broadcast->delivered_count,
                'opened' => $broadcast->opened_count,
                'failed' => $broadcast->failed_count,
            ];
        }

        return view('school.communication.broadcast.index', compact('broadcasts', 'showAll'));
    }

    public function create()
    {
        // SchoolClass uses BelongsToSchool trait (auto-scoped)
        $classes = SchoolClass::orderedByLevel()->get();
        return view('school.communication.broadcast.create', compact('classes'));
    }

    public function send(Request $request)
    {
        $request->validate([
            'subject' => 'required|string|max:255',
            'body' => 'required|string',
            'channels' => 'required|array|min:1',
            'channels.*' => 'in:mail,sms,whatsapp,push',
            'recipient_group' => 'required|in:all_parents,all_staff,specific_classes,specific_students,parents_with_due_fees,parents_with_no_dues',
            'class_ids' => 'required_if:recipient_group,specific_classes|array',
            'student_ids' => 'required_if:recipient_group,specific_students|array',
        ]);

        // Create the broadcast record first (Status: Pending)
        $broadcast = Broadcast::create([
            'school_id' => Auth::user()->school_id,
            'user_id' => Auth::id(),
            'subject' => $request->subject,
            'body' => $request->body,
            'channels' => $request->channels,
            'status' => 'pending',
            'recipient_details' => [
                'group' => $request->recipient_group,
                'class_ids' => $request->get('class_ids'),
                'student_ids' => $request->get('student_ids')
            ],
        ]);

        // Dispatch background job for bulk processing
        ProcessBroadcast::dispatch($broadcast);

        return redirect()->route('school.communicate.broadcast.index')
            ->with('success', 'Broadcast message has been queued for background processing. You can check the status and analytics in the history table.');
    }
}
