<?php

namespace App\Http\Controllers\School;

use App\Http\Controllers\Controller;
use App\Models\ChatMessage;
use App\Models\ChatMessageReport;
use App\Models\ChatThread;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * School-admin oversight of the Student–Teacher Chat module: read any
 * transcript, freeze a conversation, work the report queue, and manage the
 * per-school toggles. This is a child-safety feature — the apps tell users
 * that conversations are monitored by the school.
 */
class ChatModerationController extends Controller
{
    public function index(Request $request)
    {
        $school = Auth::user()->school;

        $threads = ChatThread::query()
            ->with(['teacher:id,name', 'counterpart:id,name', 'student', 'lastMessage'])
            ->when($request->filled('type'), fn ($q) => $q->where('type', $request->input('type')))
            ->when($request->filled('teacher'), function ($q) use ($request) {
                $term = $request->input('teacher');
                $q->whereHas('teacher', fn ($t) => $t->where('name', 'like', "%{$term}%"));
            })
            ->when($request->filled('student'), function ($q) use ($request) {
                $term = $request->input('student');
                $q->whereHas('student', function ($s) use ($term) {
                    $s->where('first_name', 'like', "%{$term}%")
                        ->orWhere('last_name', 'like', "%{$term}%");
                });
            })
            ->when($request->input('frozen') === '1', fn ($q) => $q->where('is_frozen', true))
            ->orderByDesc('last_message_at')
            ->paginate(25)
            ->withQueryString();

        $stats = [
            'threads' => ChatThread::count(),
            'messages_today' => ChatMessage::withTrashed()->whereDate('created_at', now()->toDateString())->count(),
            'open_reports' => ChatMessageReport::where('status', ChatMessageReport::STATUS_OPEN)->count(),
            'frozen' => ChatThread::where('is_frozen', true)->count(),
        ];

        return view('school.chat.index', compact('threads', 'stats', 'school'));
    }

    public function show(ChatThread $thread)
    {
        $thread->load(['teacher:id,name', 'counterpart:id,name', 'student', 'section.schoolClass']);

        $messages = ChatMessage::withTrashed()
            ->where('thread_id', $thread->id)
            ->with('sender:id,name')
            ->orderBy('id')
            ->paginate(100)
            ->withQueryString();

        $reportedIds = ChatMessageReport::where('status', ChatMessageReport::STATUS_OPEN)
            ->whereIn('message_id', $messages->pluck('id'))
            ->pluck('message_id')
            ->all();

        return view('school.chat.show', compact('thread', 'messages', 'reportedIds'));
    }

    public function freeze(ChatThread $thread)
    {
        $thread->forceFill(['is_frozen' => true])->save();

        return back()->with('success', 'Conversation locked. Participants can read it but no longer send messages.');
    }

    public function unfreeze(ChatThread $thread)
    {
        $thread->forceFill(['is_frozen' => false])->save();

        return back()->with('success', 'Conversation unlocked.');
    }

    public function reports(Request $request)
    {
        $status = $request->input('status', ChatMessageReport::STATUS_OPEN);

        $reports = ChatMessageReport::query()
            ->when(in_array($status, ['open', 'resolved', 'dismissed'], true), fn ($q) => $q->where('status', $status))
            ->with(['message.sender:id,name', 'message.thread.student', 'reporter:id,name', 'handler:id,name'])
            ->orderByDesc('id')
            ->paginate(25)
            ->withQueryString();

        return view('school.chat.reports', compact('reports', 'status'));
    }

    public function resolveReport(Request $request, ChatMessageReport $report)
    {
        $validated = $request->validate([
            'action' => 'required|in:resolved,dismissed',
            'remove_message' => 'nullable|boolean',
        ]);

        $report->forceFill([
            'status' => $validated['action'],
            'handled_by' => Auth::id(),
        ])->save();

        // Optionally take the reported message down while resolving.
        if ($validated['action'] === 'resolved' && $request->boolean('remove_message') && $report->message && !$report->message->trashed()) {
            $report->message->delete();
        }

        return back()->with('success', 'Report ' . $validated['action'] . '.');
    }

    public function updateSettings(Request $request)
    {
        $school = Auth::user()->school;

        $school->forceFill([
            'chat_enabled' => $request->boolean('chat_enabled'),
            'chat_teacher_student_enabled' => $request->boolean('chat_teacher_student_enabled'),
            'chat_teacher_parent_enabled' => $request->boolean('chat_teacher_parent_enabled'),
        ])->save();

        return back()->with('success', 'Chat settings updated.');
    }
}
