<?php

namespace App\Notifications;

use App\Models\LeaveRequest;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;

class AdminLeaveRequestNotification extends Notification implements ShouldQueue
{
    use Queueable, \App\Traits\AppliesSchoolSmtp;
    public LeaveRequest $leaveRequest;
    public $school;

    public function __construct(LeaveRequest $leaveRequest)
    {
        $this->leaveRequest = $leaveRequest;
        $this->school = $leaveRequest->school;
    }
    public function via($notifiable): array
    {
        return ['mail', 'database'];
    }

    public function toArray($notifiable): array
    {
        return [
            'title'   => 'New Leave Request',
            'message' => "{$this->leaveRequest->staff->user->name} applied for leave.",
            'id'      => $this->leaveRequest->id,
            'type'    => 'student_leave_apply',
        ];
    }

    public function toMail($notifiable): MailMessage
    {
        $this->applySchoolSmtp($this->school);
        $staffName = $this->leaveRequest->staff->user->name;
        return (new MailMessage)
            ->subject("New Leave Request from {$staffName}")
            ->greeting('Hello,')
            ->line("A new leave request has been submitted by **{$staffName}** and requires your approval.")
            ->line("**Reason:** " . $this->leaveRequest->reason)
            ->line("**Dates:** " . $this->leaveRequest->start_date->format('d M') . " to " . $this->leaveRequest->end_date->format('d M, Y'))
            ->action('Approve or Reject Request', route('school.approve-leave.index'));
    }
}
