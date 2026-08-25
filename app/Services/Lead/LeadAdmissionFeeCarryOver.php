<?php

namespace App\Services\Lead;

use App\Models\AdmissionEnquiry;
use App\Models\FeeDeposit;
use App\Models\FeeGroup;
use App\Models\FeeType;
use App\Models\Student;
use App\Models\StudentFee;
use App\Models\StudentFeeItem;
use App\Services\FeePaymentService;
use Illuminate\Support\Facades\Log;

/**
 * Carries an admission fee the applicant ALREADY PAID into the new student's
 * fee ledger, as a paid item with a real receipt.
 *
 * Without this the money is real — collected through a gateway on /apply and
 * verified server-side — but it exists only as `admission_enquiries.admission_fee`
 * and never reaches accounting, so the day book under-reports collection and the
 * parent has no receipt.
 *
 * Two rules this obeys:
 *  1. **Opt-in per school** (`schools.lead_post_admission_fee`, default off).
 *     Some schools bank admission fees outside the ledger, and inventing a
 *     receipt for them would be worse than posting nothing.
 *  2. **Only money that actually arrived** — `payment_status = Verified`. A
 *     pending or manually-claimed payment is not posted.
 *
 * The payment itself goes through FeePaymentService, so the receipt number, the
 * bank-account movement and the item distribution are produced by the same code
 * as every other fee collection. Nothing here writes a deposit by hand.
 */
class LeadAdmissionFeeCarryOver
{
    public function __construct(private readonly FeePaymentService $payments)
    {
    }

    /**
     * @return FeeDeposit|null the receipt, or null when there was nothing to post
     */
    public function post(AdmissionEnquiry $lead, Student $student): ?FeeDeposit
    {
        $school = $student->school ?? \App\Models\School::withoutGlobalScopes()->find($student->school_id);

        if (!$school || !$school->lead_post_admission_fee) {
            return null;
        }

        $amount = round((float) $lead->admission_fee, 2);

        if ($amount <= 0 || $lead->payment_status !== 'Verified') {
            return null;
        }

        try {
            $studentFee = $this->createDemand($student, $amount);

            return $this->payments->processPayment(
                $studentFee,
                $amount,
                'Online',
                $lead->converted_at?->toDateString() ?? now()->toDateString(),
                $lead->transaction_id,
            );
        } catch (\Throwable $e) {
            // A ledger problem must never cost the school the admission itself —
            // the student is already created at this point. Report it loudly
            // instead, so it can be posted by hand.
            Log::error("Admission-fee carry-over failed for lead {$lead->id}: " . $e->getMessage());

            return null;
        }
    }

    /**
     * The demand this payment settles. Mirrors the "Opening Due Balance" system
     * group that StudentAdmissionService already creates, so a school sees one
     * familiar shape for both.
     */
    private function createDemand(Student $student, float $amount): StudentFee
    {
        $schoolId = $student->school_id;
        $date = $student->admission_date ?? now()->toDateString();

        $feeType = FeeType::firstOrCreate(
            ['school_id' => $schoolId, 'fee_code' => 'ADMFEE'],
            ['name' => 'Admission Fee', 'description' => 'One-time admission fee collected at application']
        );

        $feeGroup = FeeGroup::firstOrCreate(
            ['school_id' => $schoolId, 'name' => 'Admission Fee'],
            ['description' => 'System-generated group for admission fees carried over from Lead Management']
        );

        if (!$feeGroup->feeTypes()->where('fee_type_id', $feeType->id)->exists()) {
            $feeGroup->feeTypes()->attach($feeType->id, ['amount' => $amount, 'due_date' => $date]);
        }

        $studentFee = StudentFee::create([
            'school_id' => $schoolId,
            'student_id' => $student->id,
            'fee_group_id' => $feeGroup->id,
            'total_amount' => $amount,
            'paid_amount' => 0,
            'due_amount' => $amount,
            'status' => 'unpaid',
        ]);

        StudentFeeItem::create([
            'school_id' => $schoolId,
            'student_fee_id' => $studentFee->id,
            'fee_type_id' => $feeType->id,
            'due_date' => $date,
            'demand_date' => $date,
            'amount' => $amount,
            'paid_amount' => 0,
            'discount_amount' => 0,
            'fine_amount' => 0,
            'due_amount' => $amount,
            'status' => 'unpaid',
        ]);

        return $studentFee;
    }
}
