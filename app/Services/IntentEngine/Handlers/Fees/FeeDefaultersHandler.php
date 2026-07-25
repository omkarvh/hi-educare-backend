<?php

declare(strict_types=1);

namespace App\Services\IntentEngine\Handlers\Fees;

use App\Models\StudentFee;
use App\Models\User;
use App\Services\IntentEngine\Contracts\AbstractIntentHandler;
use App\Services\IntentEngine\ExtractedParams;
use Illuminate\Support\Facades\DB;

class FeeDefaultersHandler extends AbstractIntentHandler
{
    public function name(): string
    {
        return 'fees.defaulters';
    }

    public function description(): string
    {
        return 'View students with the highest pending fee dues';
    }

    public function domain(): string
    {
        return 'fees';
    }

    public function keywords(): array
    {
        return ['defaulter', 'defaulters', 'unpaid', 'pending'];
    }

    public function priority(): int
    {
        return 65;
    }

    public function execute(ExtractedParams $params, User $user, int $schoolId, string $portal): array
    {
        if ($this->isParentPortal($portal)) {
            return ['error' => 'Defaulter list is only available for school staff.'];
        }

        $school = $this->getSchool($schoolId);
        $limit = $params->getEffectiveLimit(10);

        $query = StudentFee::where('student_fees.school_id', $schoolId)
            ->where('student_fees.due_amount', '>', 0)
            ->join('students', 'student_fees.student_id', '=', 'students.id')
            ->join('student_session', 'students.id', '=', 'student_session.student_id')
            ->join('school_classes', 'student_session.school_class_id', '=', 'school_classes.id')
            ->join('sections', 'student_session.section_id', '=', 'sections.id');

        $currentSession = $this->getCurrentSession($schoolId);
        if ($currentSession) {
            $query->where('student_session.academic_session_id', $currentSession->id);
        }

        if ($params->hasClasses()) {
            $query->whereIn('student_session.school_class_id', $params->classIds());
        }

        // Aggregate dues per student
        $defaulters = $query->select(
            'students.id',
            'students.first_name',
            'students.last_name',
            'students.father_phone',
            'school_classes.name as class_name',
            'sections.name as section_name',
            DB::raw('SUM(student_fees.due_amount) as total_due')
        )
        ->groupBy(
            'students.id', 
            'students.first_name', 
            'students.last_name', 
            'students.father_phone',
            'school_classes.name', 
            'sections.name'
        )
        ->orderByDesc('total_due')
        ->limit($limit)
        ->get();

        if ($defaulters->isEmpty()) {
            return ['error' => 'No pending dues found for the specified criteria.'];
        }

        return [
            'currency_symbol' => $school->currency_symbol ?? '₹',
            'limit'           => $limit,
            'data'            => $defaulters->map(fn($d) => [
                'name'    => trim("{$d->first_name} {$d->last_name}"),
                'class'   => "{$d->class_name} ({$d->section_name})",
                'phone'   => $d->father_phone ?? 'N/A',
                'due'     => (float) $d->total_due,
            ])->toArray(),
            'class_filter' => $params->hasClasses() 
                ? implode(', ', array_column($params->classes, 'name')) 
                : 'All Classes',
        ];
    }

    public function formatResponse(array $data, ExtractedParams $params): string
    {
        if (isset($data['error'])) {
            return "✅ {$data['error']}"; // Using checkmark because no defaulters is good!
        }

        $cs = $data['currency_symbol'];
        $title = "🔴 **Top {$data['limit']} Fee Defaulters**";
        
        $lines = [
            $title,
            "🏫 **Filter:** {$data['class_filter']}",
            '',
        ];

        $headers = ['Rank', 'Student Name', 'Class', 'Pending Dues', 'Contact'];
        $rows = [];

        $totalDue = 0;
        foreach ($data['data'] as $i => $student) {
            $rank = $i + 1;
            $totalDue += $student['due'];
            
            $rows[] = [
                "#{$rank}",
                "**{$student['name']}**",
                $student['class'],
                "**{$cs}" . number_format($student['due'], 2) . "**",
                $student['phone'],
            ];
        }

        $lines[] = $this->buildMarkdownTable($headers, $rows);
        $lines[] = '';
        $lines[] = "⚠️ **Total Pending (Top {$data['limit']}):** {$cs}" . number_format($totalDue, 2);

        return implode("\n", $lines);
    }
}
