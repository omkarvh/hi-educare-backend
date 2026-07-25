<?php

declare(strict_types=1);

namespace App\Services\IntentEngine\Handlers\Attendance;

use App\Models\StudentAttendance;
use App\Models\User;
use App\Services\IntentEngine\Contracts\AbstractIntentHandler;
use App\Services\IntentEngine\ExtractedParams;
use Illuminate\Support\Facades\DB;

class AttendanceCompareHandler extends AbstractIntentHandler
{
    public function name(): string
    {
        return 'attendance.compare';
    }

    public function description(): string
    {
        return 'Compare attendance between multiple classes';
    }

    public function domain(): string
    {
        return 'attendance';
    }

    public function keywords(): array
    {
        return ['attendance', 'present', 'absent'];
    }

    public function requiredContext(): array
    {
        return ['compare', 'vs', 'versus', 'difference', 'between'];
    }

    public function priority(): int
    {
        return 70; // High priority: requires specific context and classes
    }

    public function execute(ExtractedParams $params, User $user, int $schoolId, string $portal): array
    {
        if ($this->isParentPortal($portal)) {
            return ['error' => 'Class comparison is only available for school staff.'];
        }

        if (count($params->classes) < 2) {
            return ['error' => 'Please specify at least two classes to compare (e.g. "Compare class 1A and 1B").'];
        }

        $dateRange = $params->getEffectiveDateRange();
        $classIds = $params->classIds();

        // Limit comparison to max 4 classes at once
        $classIds = array_slice($classIds, 0, 4);

        $stats = StudentAttendance::where('student_attendances.school_id', $schoolId)
            ->whereIn('student_attendances.school_class_id', $classIds)
            ->whereBetween('student_attendances.attendance_date', [$dateRange->start, $dateRange->end])
            ->join('school_classes', 'student_attendances.school_class_id', '=', 'school_classes.id')
            ->select(
                'school_classes.name as class_name',
                'school_classes.id as class_id',
                DB::raw('COUNT(DISTINCT student_id) as total_students'),
                DB::raw('COUNT(*) as total_records'),
                DB::raw("SUM(CASE WHEN student_attendances.status = 'Present' THEN 1 ELSE 0 END) as present_count"),
                DB::raw("SUM(CASE WHEN student_attendances.status = 'Absent' THEN 1 ELSE 0 END) as absent_count"),
                DB::raw("SUM(CASE WHEN student_attendances.status = 'Late' THEN 1 ELSE 0 END) as late_count")
            )
            ->groupBy('school_classes.id', 'school_classes.name')
            ->get();

        if ($stats->isEmpty()) {
            return ['error' => 'No attendance data found for the specified classes in this date range.'];
        }

        $comparisonData = [];
        foreach ($stats as $stat) {
            $percentage = $stat->total_records > 0 
                ? round(($stat->present_count / $stat->total_records) * 100, 1) 
                : 0;

            $comparisonData[] = [
                'class_name'     => $stat->class_name,
                'total_students' => $stat->total_students,
                'present'        => (int) $stat->present_count,
                'absent'         => (int) $stat->absent_count,
                'late'           => (int) $stat->late_count,
                'percentage'     => $percentage,
            ];
        }

        // Sort by percentage descending
        usort($comparisonData, fn($a, $b) => $b['percentage'] <=> $a['percentage']);

        return [
            'period' => $dateRange->label,
            'data'   => $comparisonData,
        ];
    }

    public function formatResponse(array $data, ExtractedParams $params): string
    {
        if (isset($data['error'])) {
            return "⚠️ {$data['error']}";
        }

        $lines = [
            "📊 **Attendance Comparison — {$data['period']}**",
            '',
        ];

        $headers = ['Class', 'Students', 'Present', 'Absent', 'Attendance %'];
        $rows = [];

        foreach ($data['data'] as $stat) {
            $statusEmoji = $stat['percentage'] >= 90 ? '🟢' : ($stat['percentage'] >= 75 ? '🟡' : '🔴');
            
            $rows[] = [
                "**{$stat['class_name']}**",
                (string) $stat['total_students'],
                (string) $stat['present'],
                (string) $stat['absent'],
                "{$statusEmoji} {$stat['percentage']}%",
            ];
        }

        $lines[] = $this->buildMarkdownTable($headers, $rows);
        $lines[] = '';

        // Add a winner/loser summary if there are exactly 2 classes
        if (count($data['data']) === 2) {
            $diff = abs($data['data'][0]['percentage'] - $data['data'][1]['percentage']);
            $winner = $data['data'][0]['class_name'];
            $loser = $data['data'][1]['class_name'];
            
            $lines[] = "🏆 **{$winner}** has higher attendance than **{$loser}** by **{$this->formatDecimal($diff, 1)}%**.";
        }

        return implode("\n", $lines);
    }
}
