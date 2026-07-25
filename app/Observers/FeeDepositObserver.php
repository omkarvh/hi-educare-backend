<?php

namespace App\Observers;

use App\Models\FeeDeposit;
use App\Notifications\FeeSubmissionNotification;
use App\Services\Accounting\TransactionPostingService;
use App\Services\TelegramService;
use Illuminate\Support\Facades\Log;

class FeeDepositObserver
{
    /**
     * Handle the FeeDeposit "updated" event.
     * We use "updated" because the deposit is created with amount 0
     * and then updated with the final total after items are added.
     */
    public function updated(FeeDeposit $feeDeposit): void
    {
        // Only trigger if amount has just been set to a positive value
        // and it was previously 0 (or not set). This avoids double-sending.
        if ($feeDeposit->amount > 0 && ($feeDeposit->getOriginal('amount') == 0)) {
            // Post the double-entry receipt FIRST: it runs inside the collection
            // transaction, so an accounting failure rolls back the whole receipt.
            // Idempotent — re-saves of the same deposit will not double-post.
            app(TransactionPostingService::class)->postFeeReceipt($feeDeposit);

            $this->sendNotifications($feeDeposit);
        }
    }

    /**
     * When a deposit is reverted (soft-deleted), reverse its journal entry so
     * the ledgers and dues stay consistent.
     */
    public function deleted(FeeDeposit $feeDeposit): void
    {
        app(TransactionPostingService::class)->reverseFor($feeDeposit);
    }

    /**
     * If a reverted deposit is restored, re-post a fresh receipt (the prior
     * entry is reversed, so this creates a new forward voucher).
     */
    public function restored(FeeDeposit $feeDeposit): void
    {
        app(TransactionPostingService::class)->postFeeReceipt($feeDeposit);
    }

    /**
     * Common notification logic for Fee Deposits.
     */
    protected function sendNotifications(FeeDeposit $feeDeposit): void
    {
        try {
            // 1. Resolve the recipient (Parent/Guardian User)
            $student = $feeDeposit->studentFee->student ?? null;
            if (!$student) {
                Log::warning("FeeDepositObserver: Student not found for deposit ID: {$feeDeposit->id}");
                return;
            }

            // 2. Dispatch the notification to both Parent and Student
            $parentUser = $student->parent;
            $studentUser = $student->user;

            if ($parentUser) {
                $parentUser->notify(new FeeSubmissionNotification($feeDeposit));
            }

            if ($studentUser && (!$parentUser || (
                $studentUser->id !== $parentUser->id
                && $studentUser->routeNotificationForSms(null) !== $parentUser->routeNotificationForSms(null)
            ))) {
                $studentUser->notify(new FeeSubmissionNotification($feeDeposit));
            }
        } catch (\Throwable $e) {
            // An unreachable SMTP host is logged once by the circuit breaker,
            // not once per receipt collected.
            if (!\App\Support\MailHealth::recordThrowable($e)) {
                Log::error("FeeDepositObserver Notification Failed: " . $e->getMessage(), [
                    'deposit_id' => $feeDeposit->id,
                    'student_id' => $student->id ?? 'unknown'
                ]);
            }
        }

        // 3. Telegram Alert to School Admin (completely independent try-catch)
        try {
            $school = $feeDeposit->school;
            if ($school && $school->telegram_enabled) {
                $student = $feeDeposit->studentFee->student ?? null;
                $studentName = $student ? ($student->first_name . ' ' . $student->last_name) : 'Unknown';
                $sym = $school->currency_symbol ?? '₹';
                $className = $student?->currentSession?->schoolClass?->name ?? '';

                $collectorName = $feeDeposit->collectedBy?->name ?? 'System';

                $message = "💸 <b>Fee Collected</b>\n\n"
                    . "🎓 <b>Student:</b> {$studentName}"
                    . ($className ? " ({$className})" : '') . "\n"
                    . "💰 <b>Amount:</b> {$sym}" . number_format($feeDeposit->amount, 2) . "\n"
                    . "🧾 <b>Receipt:</b> {$feeDeposit->receipt_no}\n"
                    . "💳 <b>Mode:</b> {$feeDeposit->payment_mode}\n"
                    . "👨‍💼 <b>Collected By:</b> {$collectorName}\n"
                    . "🕐 <b>Time:</b> " . now()->format('h:i A');

                app(TelegramService::class)->sendToSchool($school, $message);
            }
        } catch (\Throwable $e) {
            Log::error("FeeDepositObserver Telegram Failed: " . $e->getMessage());
        }
    }
}

