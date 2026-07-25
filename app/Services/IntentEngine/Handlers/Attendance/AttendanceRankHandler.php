<?php

declare(strict_types=1);

namespace App\Services\IntentEngine\Handlers\Attendance;

use App\Models\StudentAttendance;
use App\Models\User;
use App\Services\IntentEngine\Contracts\AbstractIntentHandler;
use App\Services\IntentEngine\ExtractedParams;
use Illuminate\Support\Facades\DB;

class AttendanceRankHandler extends AbstractIntentHandler
{
    public function name(): string
    {
        return 'attendance.rank';
    }

    public function description(): string
    {
        return 'Rank students by attendance (e.g. top 5 or lowest 10)';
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
        return ['top', 'lowest', 'bottom', 'highest', 'best', 'worst', 'rank'];
    }

    public function priority(): int
    {
        return 65;
    }

    public function execute(ExtractedParams $params, User $user, int $schoolId, string $portal): array
    {
        if ($this->isParentPortal($portal)) {
            return ['error' => 'Student rankings are only available for school staff.'];
        }

        $dateRange = $params->getEffectiveDateRange();
        $limit = $params->getEffectiveLimit(10); // Default to 10 if not specified
        $direction = $params->sortDirection; // 'asc' (lowest) or 'desc' (highest)

        $query = StudentAttendance::where('student_attendances.school_id', $schoolId)
            ->whereBetween('attendance_date', [$dateRange->start, $dateRange->end])
            ->join('students', 'student_attendances.student_id', '=', 'students.id')
            ->join('school_classes', 'student_attendances.school_class_id', '=', 'school_classes.id')
            ->join('sections', 'student_attendances.section_id', '=', 'sections.id');

        if ($params->hasClasses()) {
            $query->whereIn('student_attendances.school_class_id', $params->classIds());
        }

        // We need students with at least 5 working days in the period to make a fair ranking
        $rankings = $query->select(
            'students.id',
            'students.first_name',
            'students.last_name',
            'school_classes.name as class_name',
            'sections.name as section_name',
            DB::raw('COUNT(*) as total_days'),
            DB::raw("SUM(CASE WHEN student_attendances.status = 'Present' THEN 1 ELSE 0 END) as present_days"),
            DB::raw("SUM(CASE WHEN student_attendances.status = 'Absent' THEN 1 ELSE 0 END) as absent_days")
        )
        ->groupBy('students.id', 'students.first_name', 'students.last_name', 'school_classes.name', 'sections.name')
        ->having('total_days', '>=', 5) // Minimum days threshold
        ->get();

        if ($rankings->isEmpty()) {
            return ['error' => 'Not enough attendance data found to generate rankings (minimum 5 working days required).'];
        }

        // Calculate percentage in PHP to ensure accurate rounding
        $processed = $rankings->map(function ($row) {
            $row->percentage = round(($row->present_days / $row->total_days) * 100, 1);
            return $row;
        });

        // Sort
        if ($direction === 'asc') {
            $sorted = $processed->sortBy('percentage')->values();
        } else {
            $sorted = $processed->sortByDesc('percentage')->values();
        }

        $topN = $sorted->take($limit);

        return [
            'period'    => $dateRange->label,
            'direction' => $direction,
            'limit'     => $limit,
            'data'      => $topN->map(fn($s) => [
                'name'       => trim("{$s->first_name} {$s->last_name}"),
                'class'      => "{$s->class_name} ({$s->section_name})",
                'percentage' => $s->percentage,
                'present'    => $s->present_days,
                'total'      => $s->total_days,
            ])->toArray(),
            'class_filter' => $params->hasClasses() 
                ? implode(', ', array_column($params->classes, 'name')) 
                : 'All Classes',
        ];
    }

    public function formatResponse(array $data, ExtractedParams $params): string
    {
        if (isset($data['error'])) {
            return "⚠️ {$data['error']}";
        }

        $type = $data['direction'] === 'asc' ? 'Lowest' : 'Top';
        $emoji = $data['direction'] === 'asc' ? '📉' : '🏆';
        
        $title = "{$emoji} **{$type} {$data['limit']} Students by Attendance**";
        
        $lines = [
            $title,
            "📅 **Period:** {$data['period']} • 🏫 **Filter:** {$data['class_filter']}",
            '',
        ];

        $headers = ['Rank', 'Student Name', 'Class', 'Attendance %', 'Days Present'];
        $rows = [];

        foreach ($data['data'] as $i => $student) {
            $rank = $i + 1;
            $statusEmoji = $student['percentage'] >= 90 ? '🟢' : ($student['percentage'] >= 75 ? '🟡' : '🔴');
            
            $rows[] = [
                "#{$rank}",
                "**{$student['name']}**",
                $student['class'],
                "{$statusEmoji} {$student['percentage']}%",
                "{$student['present']}/{$student['total']}",
            ];
        }

        $lines[] = $this->buildMarkdownTable($headers, $rows);

        return implode("\n", $lines);
    }
}
