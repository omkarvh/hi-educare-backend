<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use OwenIt\Auditing\Models\Audit;
use Illuminate\Support\Str;

class AdminActivityLog extends Notification implements ShouldQueue
{
    use Queueable, \App\Traits\AppliesSchoolSmtp;

    public Audit $audit;
    public $school;

    public function __construct(Audit $audit)
    {
        $this->audit = $audit;
        $this->school = $audit->school;
    }

    public function via($notifiable): array
    {
        return ['mail'];
    }

    public function toMail($notifiable): MailMessage
    {
        $this->applySchoolSmtp($this->school);

        $userName = $this->audit->user->name ?? 'System';
        $action = $this->getActionText();
        $details = $this->getDetailsText();

        return (new MailMessage)
            ->subject("New Activity Logged: {$action}")
            ->greeting("Hello Admin,")
            ->line("A new activity was recorded in your school's ERP.")
            ->line("**User:** {$userName}")
            ->line("**Action:** {$action}")
            ->line("**Details:** {$details}")
            ->line("This is an automatic notification for your records.");
    }

    // Helper method to make the action human-readable
    private function getActionText(): string
    {
        $modelName = Str::afterLast($this->audit->auditable_type, '\\');
        return "New {$modelName} Created"; // e.g., "New FeeDeposit Created"
    }

    // Helper method to provide context about the created item
    private function getDetailsText(): string
    {
        $model = $this->audit->auditable; // The actual model (Student, FeeDeposit, etc.)
        if (!$model) {
            return "Record ID: {$this->audit->auditable_id}";
        }

        // Customize the details based on the model type
        switch ($this->audit->auditable_type) {
            case \App\Models\FeeDeposit::class:
                return "A fee of {$model->school->currency_symbol}{$model->amount} was collected from student {$model->studentFee->student->full_name}. Receipt No: {$model->receipt_no}.";
            case \App\Models\Student::class:
                $admittedClass = $model->currentSession?->schoolClass?->name ?? 'N/A';
                return "New student admitted: {$model->full_name} (Admission No: {$model->admission_no}) in Class {$admittedClass}.";
            case \App\Models\Homework::class:
                return "New homework titled '{$model->title}' was created for Class {$model->schoolClass->name}.";
            default:
                return "Record with ID {$model->id} was created.";
        }
    }
}
