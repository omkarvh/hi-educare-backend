<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

class SendFeeInvoices extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'fees:send-invoices';
    protected $description = 'Send upcoming fee invoices to parents via email.';

    public function handle()
    {
        $this->info('Starting invoice generation...');

        // Target Date: 3 Days from now
        $targetDate = \Carbon\Carbon::now()->addDays(3)->format('Y-m-d');

        $this->info("Checking for fees due on: {$targetDate}");

        // Find StudentFeeItems due on this date that are NOT paid
        // We group by StudentFee (the parent record) to send 1 email per Fee Group, not per item.
        $upcomingItems = \App\Models\StudentFeeItem::whereDate('due_date', $targetDate)
            ->where('status', '!=', 'paid')
            ->with('studentFee.student.user', 'studentFee.feeGroup')
            ->get();

        $groupedByStudentFee = $upcomingItems->groupBy('student_fee_id');

        $count = 0;
        foreach ($groupedByStudentFee as $studentFeeId => $items) {
            $studentFee = $items->first()->studentFee;

            if (!$studentFee || !$studentFee->student) {
                continue;
            }

            $student = $studentFee->student;
            $notifiable = $student->parent;

            if ($notifiable) {
                try {
                    $notifiable->notify(new \App\Notifications\FeeInvoiceNotification($studentFee, $targetDate));
                    $this->info("Sent invoice to parent of: {$student->full_name}");
                    $count++;
                } catch (\Exception $e) {
                    $this->error("Failed to send to {$student->full_name}: " . $e->getMessage());
                }
            } else {
                // Fallback: Check if student has an email or guardian email directly
                // For now, we only notify registered users (parents)
                $this->warn("No parent user found for: {$student->full_name}");
            }
        }

        $this->info("Sent {$count} invoices.");
    }
}
