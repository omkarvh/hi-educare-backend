<?php

namespace App\Http\Controllers\School;

use App\Http\Controllers\Controller;
use App\Models\ChatMessage;
use App\Models\ChatThread;
use App\Services\ChatService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Teacher-facing messaging in the school web panel — the same conversations
 * the staff app shows, for teachers who work at a desk.
 *
 * Every rule (reachability, school toggles, freeze, unsend window) lives in
 * ChatService, so web and app behave identically. Distinct from
 * {@see ChatModerationController}, which is the admin's read-only oversight.
 *
 * All endpoints except index() return JSON — the page polls them.
 */
class ChatController extends Controller
{
    public function __construct(
        private readonly ChatService $chat,
    ) {}

    public function index(Request $request)
    {
        $user = $request->user();
        $config = $this->chat->configFor($user);

        // Non-teaching staff (e.g. an admin with no Staff profile) land here
        // from a bookmark: the view shows a pointer to Chat Moderation.
        $threads = $config['role'] === 'teacher' && $config['enabled']
            ? $this->chat->listThreads($user)
            : [];

        return view('school.chat.messages', compact('config', 'threads'));
    }

    public function threads(Request $request): JsonResponse
    {
        return response()->json([
            'data' => $this->chat->listThreads($request->user()),
            'unread_total' => $this->chat->unreadTotal($request->user()),
        ]);
    }

    public function contacts(Request $request): JsonResponse
    {
        return response()->json(['data' => $this->chat->contactsFor($request->user())]);
    }

    public function openThread(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'type' => 'required|string|in:teacher_student,teacher_parent',
            'student_id' => 'required|integer',
        ]);

        $thread = $this->chat->findOrCreateThread($request->user(), $validated);

        return response()->json(['data' => ['id' => $thread->id, 'type' => $thread->type]]);
    }

    public function messages(Request $request, ChatThread $thread): JsonResponse
    {
        $this->chat->assertMember($thread, $request->user());

        $validated = $request->validate([
            'after_id' => 'nullable|integer',
            'before_id' => 'nullable|integer',
        ]);

        return response()->json([
            'data' => $this->chat->messages(
                $thread,
                isset($validated['after_id']) ? (int) $validated['after_id'] : null,
                isset($validated['before_id']) ? (int) $validated['before_id'] : null,
            ),
            'is_frozen' => (bool) $thread->is_frozen,
        ]);
    }

    public function send(Request $request, ChatThread $thread): JsonResponse
    {
        $validated = $request->validate([
            'body' => 'nullable|string|max:5000',
            'attachment' => 'nullable|file|mimes:jpg,jpeg,png,webp,pdf|max:5120',
        ]);

        $message = $this->chat->sendMessage(
            $thread,
            $request->user(),
            $validated['body'] ?? null,
            $request->file('attachment'),
        );

        return response()->json(['data' => $message->toApiArray()]);
    }

    public function markRead(Request $request, ChatThread $thread): JsonResponse
    {
        $validated = $request->validate([
            'up_to_message_id' => 'required|integer',
        ]);

        return response()->json([
            'data' => $this->chat->markRead($thread, $request->user(), (int) $validated['up_to_message_id']),
        ]);
    }

    public function unsend(Request $request, ChatMessage $message): JsonResponse
    {
        $this->chat->unsend($message, $request->user());

        return response()->json(['data' => ['id' => $message->id, 'is_deleted' => true]]);
    }
}
