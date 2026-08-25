<?php

declare(strict_types=1);

namespace App\Services\IntentEngine\Handlers\Fees;

use App\Models\StudentFee;
use App\Models\User;
use App\Services\IntentEngine\Contracts\AbstractIntentHandler;
use App\Services\IntentEngine\ExtractedParams;
use Illuminate\Support\Facades\DB;

class FeeClasswiseHandler extends AbstractIntentHandler
{
    public function name(): string
    {
        return 'fees.classwise';
    }

    public function description(): string
    {
        return 'View fee collection and dues breakdown by class';
    }

    public function domain(): string
    {
        return 'fees';
    }

    public function keywords(): array
    {
        return ['fee', 'fees', 'dues', 'collection'];
    }

    public function requiredContext(): array
    {
        return ['class', 'classwise', 'classes', 'breakdown'];
    }

    public function priority(): int
    {
        return 65;
    }

    public function execute(ExtractedParams $params, User $user, int $schoolId, string $portal): array
    {
        if ($this->isParentPortal($portal)) {
            return ['error' => 'Class-wise fee data is only available for school staff.'];
        }

        $school = $this->getSchool($schoolId);
        
        $query = StudentFee::where('student_fees.school_id', $schoolId)
            ->join('students', 'student_fees.student_id', '=', 'students.id')
            ->join('student_session', 'students.id', '=', 'student_session.student_id')
            ->join('school_classes', 'student_session.school_class_id', '=', 'school_classes.id');

        $currentSession = $this->getCurrentSession($schoolId);
        if ($currentSession) {
            $query->where('student_session.academic_session_id', $currentSession->id);
        }

        if ($params->hasClasses()) {
            $query->whereIn('student_session.school_class_id', $params->classIds());
        }

        $stats = $query->select(
            'school_classes.name as class_name',
            DB::raw('COUNT(DISTINCT students.id) as student_count'),
            DB::raw('SUM(student_fees.total_amount) as total_assigned'),
            DB::raw('SUM(student_fees.paid_amount) as total_paid'),
            DB::raw('SUM(student_fees.due_amount) as total_due')
        )
        ->groupBy('school_classes.id', 'school_classes.name')
        ->orderByRaw('MIN(' . \App\Models\SchoolClass::levelOrderSql() . ')')
        ->orderBy('school_classes.name')
        ->get();

        if ($stats->isEmpty()) {
            return ['error' => 'No fee data found.'];
        }

        return [
            'currency_symbol' => $school->currency_symbol ?? '₹',
            'data'            => $stats->map(function($s) {
                $rate = $s->total_assigned > 0 ? ($s->total_paid / $s->total_assigned) * 100 : 0;
                return [
                    'class'    => $s->class_name,
                    'students' => $s->student_count,
                    'assigned' => (float) $s->total_assigned,
                    'paid'     => (float) $s->total_paid,
                    'due'      => (float) $s->total_due,
                    'rate'     => round($rate, 1),
                ];
            })->toArray(),
        ];
    }

    public function formatResponse(array $data, ExtractedParams $params): string
    {
        if (isset($data['error'])) {
            return "⚠️ {$data['error']}";
        }

        $cs = $data['currency_symbol'];
        $lines = [
            "📊 **Class-wise Fee Collection Status**",
            '',
        ];

        $headers = ['Class', 'Collection Rate', 'Total Collected', 'Pending Dues'];
        $rows = [];

        $totalAssigned = 0;
        $totalPaid = 0;
        $totalDue = 0;

        foreach ($data['data'] as $stat) {
            $totalAssigned += $stat['assigned'];
            $totalPaid += $stat['paid'];
            $totalDue += $stat['due'];
            
            $statusEmoji = $stat['rate'] >= 80 ? '🟢' : ($stat['rate'] >= 50 ? '🟡' : '🔴');
            
            $rows[] = [
                "**{$stat['class']}**",
                "{$statusEmoji} {$stat['rate']}%",
                "{$cs}" . number_format($stat['paid'], 2),
                "**{$cs}" . number_format($stat['due'], 2) . "**",
            ];
        }

        $lines[] = $this->buildMarkdownTable($headers, $rows);
        $lines[] = '';
        
        $overallRate = $totalAssigned > 0 ? round(($totalPaid / $totalAssigned) * 100, 1) : 0;
        $overallEmoji = $overallRate >= 80 ? '🟢' : ($overallRate >= 50 ? '🟡' : '🔴');
        
        $lines[] = "**School Overall:** {$overallEmoji} {$overallRate}% Collected | Pending: **{$cs}" . number_format($totalDue, 2) . "**";

        return implode("\n", $lines);
    }
}
