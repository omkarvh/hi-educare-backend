<?php

namespace App\Jobs;

use App\Models\Broadcast;
use App\Models\User;
use App\Models\BroadcastLog;
use App\Notifications\ManualBroadcastNotification;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Notification;

class ProcessBroadcast implements ShouldQueue
{
    use Queueable;

    public $broadcast;

    /**
     * Create a new job instance.
     */
    public function __construct(Broadcast $broadcast)
    {
        $this->broadcast = $broadcast;
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        $details = $this->broadcast->recipient_details;
        $group = $details['group'] ?? null;

        $query = User::query()->where('school_id', $this->broadcast->school_id);

        switch ($group) {
            case 'all_parents':
                $query->where('user_type', 'parent');
                break;
            case 'all_staff':
                $query->whereIn('user_type', ['teacher', 'school_admin', 'accountant', 'librarian', 'receptionist']);
                break;
            case 'specific_classes':
                $classIds = $details['class_ids'] ?? [];
                $query->where('user_type', 'parent')
                    ->whereHas('children.sessions', fn($q) => $q->whereIn('school_class_id', $classIds));
                break;
            case 'specific_students':
                $studentIds = $details['student_ids'] ?? [];
                $query->where('user_type', 'parent')
                    ->whereHas('children', fn($q) => $q->whereIn('id', $studentIds));
                break;
            case 'parents_with_due_fees':
                $query->where('user_type', 'parent')
                    ->whereHas('children.studentFees', fn($q) => $q->where('due_amount', '>', 0));
                break;
            case 'parents_with_no_dues':
                $query->where('user_type', 'parent')
                    ->whereDoesntHave('children.studentFees', fn($q) => $q->where('due_amount', '>', 0));
                break;
        }

        // Process in chunks to handle thousands of recipients
        $query->chunk(100, function ($recipients) {
            $logs = [];
            foreach ($recipients as $recipient) {
                // Send Notification (This triggers the NotificationSent event which upgrades logs to 'delivered')
                $recipient->notify(new ManualBroadcastNotification($this->broadcast));

                // Prepare Logging
                foreach ($this->broadcast->channels as $channel) {
                    $logs[] = [
                        'broadcast_id' => $this->broadcast->id,
                        'school_id' => $this->broadcast->school_id,
                        'user_id' => $recipient->id,
                        'channel' => $channel,
                        'status' => 'sent',
                        'created_at' => now(),
                        'updated_at' => now(),
                    ];
                }
            }
            // Bulk insert logs for this chunk
            BroadcastLog::insert($logs);
        });

        // Update total recipients in broadcast model
        $totalCount = BroadcastLog::where('broadcast_id', $this->broadcast->id)->distinct('user_id')->count('user_id');
        $this->broadcast->update(['total_recipients' => $totalCount, 'status' => 'completed']);
    }
}
