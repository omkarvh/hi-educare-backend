<?php

namespace App\Http\Controllers\Api\V1\Chat;

use App\Http\Controllers\Controller;
use App\Models\ChatMessage;
use App\Models\ChatThread;
use App\Services\ChatService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Shared chat endpoints for the staff and parent apps — the caller's role
 * (teacher / student / parent) decides which side of a thread they are.
 * All reachability and toggle rules live in ChatService.
 */
class ChatController extends Controller
{
    public function __construct(
        private readonly ChatService $chat,
    ) {}

    /** Feature flags for this user. Never 403s — the apps gate their UI on it. */
    public function config(Request $request): JsonResponse
    {
        return response()->json(['data' => $this->chat->configFor($request->user())]);
    }

    /** Who the caller may open a conversation with. */
    public function contacts(Request $request): JsonResponse
    {
        return response()->json(['data' => $this->chat->contactsFor($request->user())]);
    }

    /** The caller's inbox. */
    public function threads(Request $request): JsonResponse
    {
        return response()->json([
            'data' => $this->chat->listThreads($request->user()),
            'unread_total' => $this->chat->unreadTotal($request->user()),
        ]);
    }

    /** Find-or-create a thread (idempotent — reopening returns the same row). */
    public function storeThread(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'type' => 'nullable|string|in:teacher_student,teacher_parent',
            'student_id' => 'nullable|integer',
            'teacher_user_id' => 'nullable|integer',
        ]);

        $thread = $this->chat->findOrCreateThread($request->user(), $validated);

        return response()->json(['data' => ['id' => $thread->id, 'type' => $thread->type]], 201);
    }

    /** ?after_id= is the live incremental poll; ?before_id= pages history. */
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

    public function storeMessage(Request $request, ChatThread $thread): JsonResponse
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

        return response()->json(['data' => $message->toApiArray()], 201);
    }

    public function markRead(Request $request, ChatThread $thread): JsonResponse
    {
        $validated = $request->validate([
            'up_to_message_id' => 'required|integer',
        ]);

        $state = $this->chat->markRead($thread, $request->user(), (int) $validated['up_to_message_id']);

        return response()->json(['data' => $state]);
    }

    public function unsend(Request $request, ChatMessage $message): JsonResponse
    {
        $this->chat->unsend($message, $request->user());

        return response()->json(['data' => ['id' => $message->id, 'is_deleted' => true]]);
    }

    public function report(Request $request, ChatMessage $message): JsonResponse
    {
        $validated = $request->validate([
            'reason' => 'nullable|string|max:500',
        ]);

        $report = $this->chat->report($message, $request->user(), $validated['reason'] ?? null);

        return response()->json(['data' => ['id' => $report->id, 'status' => $report->status]], 201);
    }
}
