<?php

namespace App\Http\Controllers\Api\V1\Parent;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Notifications\DatabaseNotification;

/**
 * In-app notification center for the parent/student app.
 *
 * Reads from Laravel's standard `notifications` table (the `database` channel),
 * scoped to the authenticated user via the Notifiable trait. Parent-facing
 * notifications (new notices, manual broadcasts) now persist to this channel
 * so the app can show a history + unread badge rather than only transient push.
 */
class NotificationController extends Controller
{
    /**
     * Paginated list of the authenticated user's notifications.
     */
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();

        $paginator = $user->notifications()->paginate(30);

        $data = $paginator->getCollection()
            ->map(fn (DatabaseNotification $n) => $this->transform($n))
            ->all();

        return response()->json([
            'data' => $data,
            'meta' => [
                'current_page' => $paginator->currentPage(),
                'last_page'    => $paginator->lastPage(),
                'total'        => $paginator->total(),
            ],
            'unread_count' => $user->unreadNotifications()->count(),
        ]);
    }

    /**
     * Lightweight unread count for the bell badge.
     */
    public function unreadCount(Request $request): JsonResponse
    {
        return response()->json([
            'count' => $request->user()->unreadNotifications()->count(),
        ]);
    }

    /**
     * Mark a single notification as read.
     */
    public function markRead(Request $request, string $id): JsonResponse
    {
        $notification = $request->user()->notifications()->whereKey($id)->first();

        if ($notification === null) {
            return response()->json(['message' => 'Notification not found.'], 404);
        }

        $notification->markAsRead();

        return response()->json(['message' => 'Marked as read.']);
    }

    /**
     * Mark all unread notifications as read.
     */
    public function markAllRead(Request $request): JsonResponse
    {
        $request->user()->unreadNotifications->markAsRead();

        return response()->json(['message' => 'All notifications marked as read.']);
    }

    /**
     * Normalise a stored notification into the shape the app expects.
     */
    private function transform(DatabaseNotification $n): array
    {
        $payload = $n->data ?? [];

        return [
            'id'               => $n->id,
            'type'             => $payload['type'] ?? 'general',
            'title'            => $payload['title'] ?? 'Notification',
            'body'             => $payload['body'] ?? '',
            'icon'             => $payload['icon'] ?? null,
            'data'             => $payload,
            'is_read'          => $n->read_at !== null,
            'created_at'       => optional($n->created_at)->toIso8601String(),
            'created_at_human' => optional($n->created_at)->diffForHumans(),
        ];
    }
}
