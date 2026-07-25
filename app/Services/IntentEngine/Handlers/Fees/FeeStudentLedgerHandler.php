<?php

declare(strict_types=1);

namespace App\Services\IntentEngine\Handlers\Fees;

use App\Models\FeeDeposit;
use App\Models\Student;
use App\Models\User;
use App\Services\IntentEngine\Contracts\AbstractIntentHandler;
use App\Services\IntentEngine\ExtractedParams;

class FeeStudentLedgerHandler extends AbstractIntentHandler
{
    public function name(): string
    {
        return 'fees.student_ledger';
    }

    public function description(): string
    {
        return 'View fee details for a specific student';
    }

    public function domain(): string
    {
        return 'fees';
    }

    public function keywords(): array
    {
        return ['fee', 'fees', 'dues', 'ledger', 'payment', 'paid'];
    }

    public function priority(): int
    {
        return 75; // High priority if student names are extracted
    }

    public function requiredContext(): array
    {
        return []; // We rely on ParameterExtractor finding a student
    }

    public function execute(ExtractedParams $params, User $user, int $schoolId, string $portal): array
    {
        if ($this->isParentPortal($portal)) {
            // Parent portal has its own logic in FeeSummaryHandler
            return [];
        }

        if (!$params->hasStudents()) {
            return ['error' => 'Please provide a student name to look up their fees.'];
        }

        $searchName = $params->students[0]['name'];

        $student = Student::where('school_id', $schoolId)
            ->where(function ($q) use ($searchName) {
                $q->where('first_name', 'like', "%{$searchName}%")
                  ->orWhere('last_name', 'like', "%{$searchName}%")
                  ->orWhereRaw("CONCAT(first_name, ' ', last_name) LIKE ?", ["%{$searchName}%"])
                  ->orWhere('admission_no', $searchName);
            })
            ->first();

        if (!$student) {
            return ['error' => "Could not find any student matching \"{$searchName}\"."];
        }

        $school = $this->getSchool($schoolId);

        $totalDue = (float) $student->studentFees()->sum('due_amount');
        $totalPaid = (float) $student->studentFees()->sum('paid_amount');
        $totalAssigned = (float) $student->studentFees()->sum('total_amount');

        // Recent transactions
        $recentPayments = FeeDeposit::whereHas('studentFee', function ($q) use ($student) {
                $q->where('student_id', $student->id);
            })
            ->with('studentFee.feeMaster')
            ->orderByDesc('payment_date')
            ->limit(3)
            ->get();

        return [
            'student_name'    => trim("{$student->first_name} {$student->last_name}"),
            'admission_no'    => $student->admission_no,
            'currency_symbol' => $school->currency_symbol ?? '₹',
            'total_assigned'  => $totalAssigned,
            'total_paid'      => $totalPaid,
            'total_due'       => $totalDue,
            'recent_payments' => $recentPayments->map(fn($p) => [
                'date'   => $p->payment_date->format('d M Y'),
                'amount' => (float) $p->amount,
                'mode'   => $p->payment_mode,
                'fee'    => $p->studentFee->feeMaster->name ?? 'Fee Payment',
            ])->toArray(),
        ];
    }

    public function formatResponse(array $data, ExtractedParams $params): string
    {
        if (empty($data)) {
            return '';
        }

        if (isset($data['error'])) {
            // We return empty if no student matched so maybe it's not a student query
            return "⚠️ {$data['error']}"; 
        }

        $cs = $data['currency_symbol'];
        $statusIcon = $data['total_due'] > 0 ? '🔴' : '🟢';
        $statusText = $data['total_due'] > 0 ? 'Pending Dues' : 'All Clear';

        $lines = [
            "💰 **Fee Ledger for {$data['student_name']}** (Adm: {$data['admission_no']})",
            '',
            "- **Total Assigned:** {$cs}" . number_format($data['total_assigned'], 2),
            "- **Total Paid:** ✅ {$cs}" . number_format($data['total_paid'], 2),
            "- **Current Dues:** {$statusIcon} **{$cs}" . number_format($data['total_due'], 2) . "** ({$statusText})",
            '',
        ];

        if (!empty($data['recent_payments'])) {
            $lines[] = "**Recent Payments:**";
            $headers = ['Date', 'Fee Type', 'Amount', 'Mode'];
            $rows = array_map(fn($p) => [
                $p['date'],
                $p['fee'],
                "{$cs}" . number_format($p['amount'], 2),
                ucfirst($p['mode']),
            ], $data['recent_payments']);

            $lines[] = $this->buildMarkdownTable($headers, $rows);
        } else {
            $lines[] = "_No payment history found._";
        }

        return implode("\n", $lines);
    }
}
