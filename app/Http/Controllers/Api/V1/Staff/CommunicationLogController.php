<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Staff;

use App\Http\Controllers\Controller;
use App\Models\NotificationDeliverabilityLog;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CommunicationLogController extends Controller
{
    /**
     * Display a paginated list of communication logs for the current school.
     *
     * Query params:
     *   - channel: sms|mail|whatsapp (optional, omit for all)
     *   - search:  partial match on recipient name/email (optional)
     *   - page:    pagination cursor (default 1)
     */
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();

        // Permission gate: require Spatie permission OR school_admin role
        if (! $user->can('communication.log.view') && ! $user->hasRole('school_admin')) {
            return response()->json([
                'message' => 'You do not have permission to view communication logs.',
            ], 403);
        }

        $request->validate([
            'channel' => 'nullable|string|in:sms,mail,whatsapp',
            'search'  => 'nullable|string|max:100',
        ]);

        $schoolId = (int) $user->school_id;
        $channel  = $request->input('channel');
        $search   = $request->input('search');

        $query = NotificationDeliverabilityLog::where('school_id', $schoolId)
            ->with(['notifiable'])
            ->orderBy('created_at', 'desc');

        if ($channel !== null && $channel !== '') {
            $query->where('channel', $channel);
        }

        if ($search !== null && $search !== '') {
            $query->where(function ($q) use ($search): void {
                $q->where('recipient_email', 'like', "%{$search}%")
                  ->orWhere('subject', 'like', "%{$search}%")
                  ->orWhereHasMorph('notifiable', ['*'], function ($mq) use ($search): void {
                      $mq->where(function ($inner) use ($search): void {
                          $inner->where('first_name', 'like', "%{$search}%")
                                ->orWhere('last_name', 'like', "%{$search}%")
                                ->orWhere('name', 'like', "%{$search}%");
                      });
                  });
            });
        }

        $logs = $query->paginate(20);

        $formattedLogs = collect($logs->items())->map(function (NotificationDeliverabilityLog $log): array {
            $recipientName = 'Deleted Account';
            $recipientType = 'Unknown';

            if ($log->notifiable !== null) {
                $recipientType = class_basename($log->notifiable_type);
                $recipientName = $log->notifiable->first_name
                    ?? $log->notifiable->name
                    ?? 'N/A';

                // Append last_name if available
                if (isset($log->notifiable->last_name) && $log->notifiable->last_name !== null) {
                    $recipientName .= ' ' . $log->notifiable->last_name;
                }
            }

            return [
                'id'                => $log->id,
                'recipient_name'    => $recipientName,
                'recipient_type'    => $recipientType,
                'contact_addr'      => $log->recipient_email ?? 'N/A',
                'channel'           => $log->channel ?? 'unknown',
                'notification_type' => class_basename($log->notification_class ?? 'General'),
                'status'            => $log->status ?? 'unknown',
                'reason'            => $log->reason,
                'subject'           => $log->subject,
                'message_content'   => $log->message_content,
                'created_at'        => $log->created_at?->format('d M Y, h:i A') ?? 'N/A',
            ];
        });

        return response()->json([
            'data' => $formattedLogs,
            'meta' => [
                'current_page' => $logs->currentPage(),
                'last_page'    => $logs->lastPage(),
                'per_page'     => $logs->perPage(),
                'total'        => $logs->total(),
            ],
        ]);
    }
}
