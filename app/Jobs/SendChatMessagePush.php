<?php

namespace App\Jobs;

use App\Models\ChatMessage;
use App\Services\FcmService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * Best-effort FCM wake-up for a new chat message. The message is already
 * committed to MySQL before this runs — a push failure must never fail the
 * send, so the whole body is guarded. Dispatched with afterResponse() so the
 * sync queue driver still doesn't add latency to the send request.
 */
class SendChatMessagePush implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 1;

    public function __construct(
        public readonly int $messageId,
    ) {}

    public function handle(FcmService $fcmService): void
    {
        try {
            $message = ChatMessage::with(['thread.school', 'thread.participants.user', 'sender'])
                ->withoutGlobalScope(\App\Scopes\SchoolScope::class)
                ->find($this->messageId);

            if (!$message || !$message->thread || !$message->thread->school) {
                return;
            }

            $school = $message->thread->school;
            if (!$school->fcm_enabled || !$fcmService->isConfigured()) {
                return;
            }

            $recipientId = $message->thread->otherUserId($message->sender_id);
            $recipient = $message->thread->participants
                ->firstWhere('user_id', $recipientId)?->user;
            if (!$recipient) {
                return;
            }

            $preview = $message->body !== null && $message->body !== ''
                ? Str::limit($message->body, 120)
                : '📎 ' . ($message->attachment_name ?: 'Attachment');

            $fcmService->sendToUser(
                $recipient,
                $school->id,
                $message->sender->name ?? 'New message',
                $preview,
                [
                    'type' => 'chat_message',
                    'thread_id' => (string) $message->thread_id,
                    'message_id' => (string) $message->id,
                ]
            );
        } catch (\Throwable $e) {
            Log::warning('[Chat] Push for message ' . $this->messageId . ' failed: ' . $e->getMessage());
        }
    }
}
