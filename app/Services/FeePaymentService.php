<?php

namespace App\Services;

use App\Models\FeeDeposit;
use App\Models\DepositItem;
use App\Models\StudentFee;
use Illuminate\Support\Facades\DB;
// 1. Import the necessary classes
use Illuminate\Support\Facades\Log;
use App\Services\ReceiptNumberService;

class FeePaymentService
{
    public function processPayment(StudentFee $studentFee, float $amount, string $paymentMode, string $paymentDate, ?string $transactionId = null, ?int $bankAccountId = null): FeeDeposit
    {
        $feeDeposit = null;

        DB::transaction(function () use ($studentFee, $amount, $paymentMode, $paymentDate, $transactionId, $bankAccountId, &$feeDeposit) {

            // Resolve bank account if not provided
            if (!$bankAccountId) {
                $type = (str_contains(strtolower($paymentMode), 'online') ||
                    str_contains(strtolower($paymentMode), 'bank') ||
                    str_contains(strtolower($paymentMode), 'gateway')) ? 'bank' : 'cash';

                $account = \App\Models\SchoolBankAccount::getOrCreateDefault($studentFee->school_id, $type);
                $bankAccountId = $account->id;
            }

            $school = \App\Models\School::withoutGlobalScopes()->find($studentFee->school_id);

            $feeDeposit = FeeDeposit::create([
                'student_fee_id' => $studentFee->id,
                'amount' => $amount,
                'payment_date' => $paymentDate,
                'payment_mode' => $paymentMode,
                'receipt_no' => app(ReceiptNumberService::class)->generate(
                    $school,
                    \Carbon\Carbon::parse($paymentDate)
                ),
                'transaction_id' => $transactionId,
                'school_bank_account_id' => $bankAccountId,
                'school_id' => $studentFee->school_id,
                'collected_by_user_id' => auth()->id(),
            ]);

            // Update the bank account balance
            $account = \App\Models\SchoolBankAccount::find($bankAccountId);
            if ($account) {
                $account->increment('current_balance', $amount);
            }

            $remainingAmountToDistribute = $amount;

            $dueItems = $studentFee->items()->where('status', '!=', 'paid')->orderBy('due_date', 'asc')->get();

            foreach ($dueItems as $item) {
                if ($remainingAmountToDistribute <= 0) {
                    break;
                }

                $amountToPayForItem = min($remainingAmountToDistribute, $item->due_amount);

                DepositItem::create([
                    'fee_deposit_id' => $feeDeposit->id,
                    'student_fee_item_id' => $item->id,
                    'amount' => $amountToPayForItem,
                ]);

                $item->paid_amount += $amountToPayForItem;
                $item->due_amount -= $amountToPayForItem;
                $item->status = ($item->due_amount <= 0) ? 'paid' : 'partial';
                $item->save();

                $remainingAmountToDistribute -= $amountToPayForItem;
            }

            $studentFee->recalculate();
        });


        if (!$feeDeposit) {
            throw new \Exception("Payment processing failed to create a deposit record.");
        }

        return $feeDeposit;
    }
}
