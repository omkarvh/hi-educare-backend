<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Parent;

use App\Http\Controllers\Controller;
use App\Models\NotificationDeliverabilityLog;
use App\Models\Student;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CommunicationHistoryController extends Controller
{
    /**
     * Display the communication history for the selected student and parent.
     */
    public function index(Request $request): JsonResponse
    {
        $request->validate([
            'student_id' => 'required|integer|exists:students,id',
            'channel' => 'required|string|in:sms,mail,whatsapp',
        ]);

        $studentId = (int) $request->input('student_id');
        $channel = $request->input('channel');
        $user = $request->user();

        // Security check
        $student = Student::where('id', $studentId)
            ->where('school_id', $user->school_id)
            ->firstOrFail();

        // Retrieve communication logs
        $logs = NotificationDeliverabilityLog::where('school_id', $user->school_id)
            ->where(function ($q) use ($student, $user) {
                $q->where(function ($sq) use ($student) {
                    $sq->where('notifiable_type', Student::class)
                       ->where('notifiable_id', $student->id);
                })->orWhere(function ($sq) use ($user) {
                    $sq->where('notifiable_type', \App\Models\User::class)
                       ->where('notifiable_id', $user->id);
                });
            })
            ->where('channel', $channel)
            ->orderBy('created_at', 'desc')
            ->paginate(15);

        $formattedLogs = collect($logs->items())->map(function ($log) {
            return [
                'id' => $log->id,
                'recipient' => $log->recipient_email ?? 'N/A',
                'status' => ucfirst($log->status ?? 'unknown'),
                'reason' => $log->reason ?? 'N/A',
                'subject' => $log->subject ?? 'N/A',
                'message_content' => $log->message_content ?? 'N/A',
                'created_at' => $log->created_at?->format('d M Y, h:i A') ?? 'N/A',
            ];
        });

        return response()->json([
            'data' => $formattedLogs,
            'meta' => [
                'current_page' => $logs->currentPage(),
                'last_page' => $logs->lastPage(),
                'per_page' => $logs->perPage(),
                'total' => $logs->total(),
            ]
        ]);
    }
}
