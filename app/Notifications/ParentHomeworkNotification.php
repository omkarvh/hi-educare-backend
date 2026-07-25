<?php

namespace App\Notifications;

use App\Models\Homework;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;

class ParentHomeworkNotification extends Notification implements ShouldQueue
{
    use Queueable, \App\Traits\AppliesSchoolSmtp;
    public Homework $homework;
    public $school;

    public function __construct(Homework $homework)
    {
        $this->homework = $homework;
        $this->school = $homework->school;
    }
    public function via($notifiable): array
    {
        return ['mail'];
    }

    public function toMail($notifiable): MailMessage
    {
        $this->applySchoolSmtp($this->school);
        return (new MailMessage)
            ->subject('New Homework Assigned: ' . $this->homework->subject->name)
            ->greeting('Dear Parent,')
            ->line("A new homework assignment titled **'{$this->homework->title}'** has been posted for your child's class.")
            ->line("**Subject:** " . $this->homework->subject->name)
            ->line("**Due Date:** " . $this->homework->due_date->format('d M, Y'))
            ->action('View Homework Details', route('parent.homework.index'));
    }
}
