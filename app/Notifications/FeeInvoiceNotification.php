<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class FeeInvoiceNotification extends Notification implements ShouldQueue
{
    use Queueable, \App\Traits\AppliesSchoolSmtp;

    public $studentFee;
    public $dueDate;
    public $school;

    /**
     * Create a new notification instance.
     */
    public function __construct($studentFee, $dueDate)
    {
        $this->studentFee = $studentFee;
        $this->dueDate = $dueDate;
        $this->school = $studentFee->student->school;
    }

    /**
     * Get the notification's delivery channels.
     *
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    /**
     * Get the mail representation of the notification.
     */
    public function toMail(object $notifiable): MailMessage
    {
        // Re-apply school-specific SMTP settings
        $this->applySchoolSmtp($this->school);

        $studentName = $this->studentFee->student->full_name;
        $feeGroupName = $this->studentFee->feeGroup->name;
        $amountDue = number_format($this->studentFee->due_amount, 2);
        $currency = config('school.currency_symbol', '$');
        $dueDateStr = \Carbon\Carbon::parse($this->dueDate)->format('d F, Y');

        return (new MailMessage)
            ->subject("Fee Invoice: {$feeGroupName} due on {$dueDateStr}")
            ->greeting("Dear Parent/Guardian,")
            ->line("This is a friendly reminder that fees for **{$studentName}** are coming due soon.")
            ->line("Fee Group: **{$feeGroupName}**")
            ->line("Amount Due: **{$currency}{$amountDue}**")
            ->line("Due Date: **{$dueDateStr}**")
            ->action('Pay Online Now', url('/parent/fees')) // Adjust URL as per actual route
            ->line('Please ensure payment is made by the due date to avoid any late fines.')
            ->line('Thank you for your cooperation.');
    }

    /**
     * Get the array representation of the notification.
     *
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            //
        ];
    }
}
