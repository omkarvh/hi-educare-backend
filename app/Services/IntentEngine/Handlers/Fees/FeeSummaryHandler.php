<?php

declare(strict_types=1);

namespace App\Services\IntentEngine\Handlers\Fees;

use App\Models\FeeDeposit;
use App\Models\StudentFee;
use App\Models\User;
use App\Services\IntentEngine\Contracts\AbstractIntentHandler;
use App\Services\IntentEngine\ExtractedParams;
use Carbon\Carbon;

/**
 * Handles fee summary queries:
 *   - "Fee collection today"
 *   - "How much collected this month?"
 *   - "Total pending dues"
 *   - "My child's fee status" (parent portal)
 */
class FeeSummaryHandler extends AbstractIntentHandler
{
    public function name(): string
    {
        return 'fees.summary';
    }

    public function description(): string
    {
        return 'View fee collection summary — today, this month, or total outstanding';
    }

    public function domain(): string
    {
        return 'fees';
    }

    public function keywords(): array
    {
        return ['fee', 'fees', 'dues', 'collection', 'payment', 'paid', 'pending', 'outstanding'];
    }

    public function priority(): int
    {
        return 40;
    }

    public function execute(ExtractedParams $params, User $user, int $schoolId, string $portal): array
    {
        if ($this->isParentPortal($portal)) {
            return $this->executeForParent($params, $user, $schoolId);
        }

        return $this->executeForSchool($params, $schoolId);
    }

    // =========================================================================
    // School Admin View
    // =========================================================================

    private function executeForSchool(ExtractedParams $params, int $schoolId): array
    {
        $school = $this->getSchool($schoolId);
        $today = Carbon::today();
        $monthStart = Carbon::now()->startOfMonth();

        $collectedToday = (float) FeeDeposit::where('school_id', $schoolId)
            ->whereDate('payment_date', $today)
            ->sum('amount');

        $collectedThisMonth = (float) FeeDeposit::where('school_id', $schoolId)
            ->where('payment_date', '>=', $monthStart)
            ->sum('amount');

        $totalOutstanding = (float) StudentFee::where('school_id', $schoolId)
            ->sum('due_amount');

        $totalAssigned = (float) StudentFee::where('school_id', $schoolId)
            ->sum('total_amount');

        $totalPaid = (float) StudentFee::where('school_id', $schoolId)
            ->sum('paid_amount');

        $totalDiscount = (float) StudentFee::where('school_id', $schoolId)
            ->sum('discount_amount');

        $collectionRate = $totalAssigned > 0
            ? round(($totalPaid / $totalAssigned) * 100, 1)
            : 0;

        // Today's transactions count
        $todayTransactions = FeeDeposit::where('school_id', $schoolId)
            ->whereDate('payment_date', $today)
            ->count();

        return [
            'type'                => 'school_summary',
            'currency_symbol'     => $school->currency_symbol ?? '₹',
            'collected_today'     => $collectedToday,
            'today_transactions'  => $todayTransactions,
            'collected_this_month' => $collectedThisMonth,
            'month_name'          => Carbon::now()->format('F Y'),
            'total_assigned'      => $totalAssigned,
            'total_paid'          => $totalPaid,
            'total_outstanding'   => $totalOutstanding,
            'total_discount'      => $totalDiscount,
            'collection_rate'     => $collectionRate,
        ];
    }

    // =========================================================================
    // Parent View
    // =========================================================================

    private function executeForParent(ExtractedParams $params, User $user, int $schoolId): array
    {
        $studentIds = $this->resolveParentStudentIds($user, $schoolId);

        if (empty($studentIds)) {
            return ['error' => 'No student profile found. Please select an active child.'];
        }

        $student = \App\Models\Student::find($studentIds[0]);

        if (!$student) {
            return ['error' => 'Student record not found.'];
        }

        $school = $this->getSchool($schoolId);

        $totalDue = (float) $student->studentFees()->sum('due_amount');
        $totalPaid = (float) $student->studentFees()->sum('paid_amount');
        $totalAssigned = (float) $student->studentFees()->sum('total_amount');

        // Last payment
        $lastPayment = FeeDeposit::whereHas('studentFee', function ($q) use ($student) {
            $q->where('student_id', $student->id);
        })->latest('payment_date')->first();

        return [
            'type'                => 'parent_summary',
            'student_name'        => $student->full_name,
            'currency_symbol'     => $school->currency_symbol ?? '₹',
            'total_assigned'      => $totalAssigned,
            'total_paid'          => $totalPaid,
            'total_due'           => $totalDue,
            'status'              => $totalDue > 0 ? 'Pending Dues' : 'All Clear ✅',
            'last_payment_date'   => $lastPayment?->payment_date?->format('d M Y') ?? 'No history',
            'last_payment_amount' => $lastPayment ? (float) $lastPayment->amount : 0,
            'last_payment_mode'   => $lastPayment?->payment_mode ?? '',
        ];
    }

    // =========================================================================
    // Response Formatting
    // =========================================================================

    public function formatResponse(array $data, ExtractedParams $params): string
    {
        if (isset($data['error'])) {
            return "⚠️ {$data['error']}";
        }

        return match ($data['type'] ?? '') {
            'school_summary' => $this->formatSchoolSummary($data),
            'parent_summary' => $this->formatParentSummary($data),
            default          => '💰 No fee data found.',
        };
    }

    private function formatSchoolSummary(array $data): string
    {
        $cs = $data['currency_symbol'];
        $rateEmoji = $data['collection_rate'] >= 80 ? '🟢' : ($data['collection_rate'] >= 50 ? '🟡' : '🔴');

        $lines = [
            '💰 **Fee Collection Summary**',
            '',
            "**📅 Today's Collection:**",
            "- Amount: **{$cs}" . number_format($data['collected_today'], 2) . "**",
            "- Transactions: **{$data['today_transactions']}**",
            '',
            "**📆 {$data['month_name']} Collection:**",
            "- Amount: **{$cs}" . number_format($data['collected_this_month'], 2) . "**",
            '',
            '**📊 Overall Status:**',
        ];

        $lines[] = $this->buildMarkdownTable(
            ['Metric', 'Amount'],
            [
                ['Total Assigned', $cs . number_format($data['total_assigned'], 2)],
                ['Total Collected', $cs . number_format($data['total_paid'], 2)],
                ['Total Discount', $cs . number_format($data['total_discount'], 2)],
                ['**Outstanding Dues**', "**{$cs}" . number_format($data['total_outstanding'], 2) . '**'],
                ['Collection Rate', "{$rateEmoji} {$this->formatPercentage($data['collection_rate'])}"],
            ]
        );

        return implode("\n", $lines);
    }

    private function formatParentSummary(array $data): string
    {
        $cs = $data['currency_symbol'];

        $lines = [
            "💰 **Fee Status for {$data['student_name']}**",
            '',
            "- **Total Fees:** {$cs}" . number_format($data['total_assigned'], 2),
            "- **Paid:** ✅ {$cs}" . number_format($data['total_paid'], 2),
            "- **Pending:** " . ($data['total_due'] > 0 ? "🔴 **{$cs}" . number_format($data['total_due'], 2) . '**' : '🟢 All Clear'),
            '',
            "**Status:** {$data['status']}",
        ];

        if ($data['last_payment_amount'] > 0) {
            $lines[] = '';
            $lines[] = "📝 **Last Payment:**";
            $lines[] = "- Amount: {$cs}" . number_format($data['last_payment_amount'], 2);
            $lines[] = "- Date: {$data['last_payment_date']}";

            if (!empty($data['last_payment_mode'])) {
                $lines[] = "- Mode: {$data['last_payment_mode']}";
            }
        }

        return implode("\n", $lines);
    }
}
