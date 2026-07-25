<?php

declare(strict_types=1);

namespace App\Services\IntentEngine\Handlers\Attendance;

use App\Models\StudentAttendance;
use App\Models\User;
use App\Services\IntentEngine\Contracts\AbstractIntentHandler;
use App\Services\IntentEngine\ExtractedParams;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Handles attendance summary queries:
 *   - "Today's attendance"
 *   - "Attendance this week"
 *   - "How many students present?"
 *   - "Attendance for class 5"
 *
 * Parent portal: returns the specific student's attendance.
 * School portal: returns school-wide or class-filtered stats.
 */
class AttendanceSummaryHandler extends AbstractIntentHandler
{
    public function name(): string
    {
        return 'attendance.summary';
    }

    public function description(): string
    {
        return 'View attendance summary — today, this week, or for a specific class';
    }

    public function domain(): string
    {
        return 'attendance';
    }

    public function keywords(): array
    {
        return ['attendance', 'present', 'absent', 'late', 'hajri', 'haazri', 'upasthiti'];
    }

    public function priority(): int
    {
        return 40; // Base attendance intent — lower than compare/rank
    }

    public function execute(ExtractedParams $params, User $user, int $schoolId, string $portal): array
    {
        // Parent portal: show specific student attendance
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
        $dateRange = $params->getEffectiveDateRange();
        $isSingleDay = $dateRange->start->isSameDay($dateRange->end);

        $query = StudentAttendance::where('school_id', $schoolId)
            ->whereBetween('attendance_date', [$dateRange->start, $dateRange->end]);

        // Optional class filter
        if ($params->hasClasses()) {
            $query->whereIn('school_class_id', $params->classIds());
        }

        if ($isSingleDay) {
            return $this->singleDaySummary($query, $dateRange, $params);
        }

        return $this->multiDaySummary($query, $dateRange, $params);
    }

    private function singleDaySummary($query, $dateRange, ExtractedParams $params): array
    {
        $total = (clone $query)->distinct('student_id')->count('student_id');
        $present = (clone $query)->where('status', 'Present')->count();
        $absent = (clone $query)->where('status', 'Absent')->count();
        $late = (clone $query)->where('status', 'Late')->count();
        $leave = (clone $query)->where('status', 'Leave')->count();
        $percentage = $total > 0 ? round(($present / $total) * 100, 1) : 0;

        return [
            'type'        => 'single_day',
            'date'        => $dateRange->label,
            'date_display' => $dateRange->start->format('d M Y (l)'),
            'total'       => $total,
            'present'     => $present,
            'absent'      => $absent,
            'late'        => $late,
            'leave'       => $leave,
            'percentage'  => $percentage,
            'class_filter' => $params->hasClasses()
                ? implode(', ', array_column($params->classes, 'name'))
                : null,
        ];
    }

    private function multiDaySummary($query, $dateRange, ExtractedParams $params): array
    {
        // Daily breakdown
        $dailyStats = (clone $query)
            ->select(
                'attendance_date',
                DB::raw('COUNT(*) as total'),
                DB::raw("SUM(CASE WHEN status = 'Present' THEN 1 ELSE 0 END) as present"),
                DB::raw("SUM(CASE WHEN status = 'Absent' THEN 1 ELSE 0 END) as absent"),
            )
            ->groupBy('attendance_date')
            ->orderBy('attendance_date')
            ->get();

        $days = $dailyStats->map(fn($stat) => [
            'date'       => Carbon::parse($stat->attendance_date)->format('d M (D)'),
            'total'      => $stat->total,
            'present'    => $stat->present,
            'absent'     => $stat->absent,
            'percentage' => $stat->total > 0 ? round(($stat->present / $stat->total) * 100, 1) : 0,
        ])->toArray();

        // Averages
        $avgPercentage = count($days) > 0
            ? round(array_sum(array_column($days, 'percentage')) / count($days), 1)
            : 0;

        return [
            'type'            => 'multi_day',
            'period'          => $dateRange->label,
            'period_display'  => $dateRange->formatForDisplay(),
            'total_days'      => count($days),
            'average_percentage' => $avgPercentage,
            'daily_breakdown' => $days,
            'class_filter'    => $params->hasClasses()
                ? implode(', ', array_column($params->classes, 'name'))
                : null,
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

        $dateRange = $params->getEffectiveDateRange();
        $student = \App\Models\Student::find($studentIds[0]);

        if (!$student) {
            return ['error' => 'Student record not found.'];
        }

        $isSingleDay = $dateRange->start->isSameDay($dateRange->end);

        if ($isSingleDay) {
            $attendance = StudentAttendance::where('student_id', $student->id)
                ->whereDate('attendance_date', $dateRange->start)
                ->first();

            return [
                'type'         => 'student_single_day',
                'student_name' => $student->full_name,
                'date'         => $dateRange->start->format('d M Y (l)'),
                'status'       => $attendance?->status ?? 'Not Marked / Holiday',
                'remark'       => $attendance?->remark ?? '',
            ];
        }

        // Multi-day for student
        $records = StudentAttendance::where('student_id', $student->id)
            ->whereBetween('attendance_date', [$dateRange->start, $dateRange->end])
            ->orderBy('attendance_date')
            ->get();

        $totalDays = $records->count();
        $presentDays = $records->where('status', 'Present')->count();
        $absentDays = $records->where('status', 'Absent')->count();
        $lateDays = $records->where('status', 'Late')->count();

        return [
            'type'         => 'student_multi_day',
            'student_name' => $student->full_name,
            'period'       => $dateRange->label,
            'total_days'   => $totalDays,
            'present'      => $presentDays,
            'absent'       => $absentDays,
            'late'         => $lateDays,
            'percentage'   => $totalDays > 0 ? round(($presentDays / $totalDays) * 100, 1) : 0,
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
            'single_day'        => $this->formatSingleDay($data),
            'multi_day'         => $this->formatMultiDay($data),
            'student_single_day' => $this->formatStudentSingleDay($data),
            'student_multi_day'  => $this->formatStudentMultiDay($data),
            default             => '📋 No attendance data found.',
        };
    }

    private function formatSingleDay(array $data): string
    {
        $title = "📋 **Attendance Summary — {$data['date_display']}**";

        if ($data['class_filter']) {
            $title .= " (Class: {$data['class_filter']})";
        }

        $lines = [$title, ''];

        if ($data['total'] === 0) {
            $lines[] = '_Attendance has not been marked yet for this date._';

            return implode("\n", $lines);
        }

        $statusEmoji = $data['percentage'] >= 90 ? '🟢' : ($data['percentage'] >= 75 ? '🟡' : '🔴');

        $lines[] = $this->buildSummaryBlock([
            'total_students_marked' => $this->formatNumber($data['total']),
            'present'               => "✅ {$this->formatNumber($data['present'])}",
            'absent'                => "❌ {$this->formatNumber($data['absent'])}",
            'late'                  => "⏰ {$this->formatNumber($data['late'])}",
            'leave'                 => "📝 {$this->formatNumber($data['leave'])}",
            'attendance_rate'       => "{$statusEmoji} {$this->formatPercentage($data['percentage'])}",
        ]);

        return implode("\n", $lines);
    }

    private function formatMultiDay(array $data): string
    {
        $title = "📋 **Attendance Summary — {$data['period']}**";

        if ($data['class_filter']) {
            $title .= " (Class: {$data['class_filter']})";
        }

        $lines = [$title, ''];
        $lines[] = "📅 **Period:** {$data['period_display']}";
        $lines[] = "📊 **Average Attendance:** {$this->formatPercentage($data['average_percentage'])}";
        $lines[] = "📆 **Working Days:** {$data['total_days']}";
        $lines[] = '';

        // Show daily breakdown as table (limit to 10 rows)
        $days = array_slice($data['daily_breakdown'], 0, 10);
        $headers = ['Date', 'Present', 'Absent', 'Rate'];
        $rows = array_map(fn(array $d) => [
            $d['date'],
            (string) $d['present'],
            (string) $d['absent'],
            $this->formatPercentage($d['percentage']),
        ], $days);

        $lines[] = $this->buildMarkdownTable($headers, $rows);

        if (count($data['daily_breakdown']) > 10) {
            $lines[] = "\n_...and " . (count($data['daily_breakdown']) - 10) . ' more days._';
        }

        return implode("\n", $lines);
    }

    private function formatStudentSingleDay(array $data): string
    {
        $statusEmoji = match ($data['status']) {
            'Present' => '✅',
            'Absent'  => '❌',
            'Late'    => '⏰',
            'Leave'   => '📝',
            default   => '⬜',
        };

        $lines = [
            "📋 **Attendance for {$data['student_name']}** — {$data['date']}",
            '',
            "**Status:** {$statusEmoji} {$data['status']}",
        ];

        if (!empty($data['remark'])) {
            $lines[] = "**Remark:** {$data['remark']}";
        }

        return implode("\n", $lines);
    }

    private function formatStudentMultiDay(array $data): string
    {
        $statusEmoji = $data['percentage'] >= 90 ? '🟢' : ($data['percentage'] >= 75 ? '🟡' : '🔴');

        return implode("\n", [
            "📋 **Attendance for {$data['student_name']}** — {$data['period']}",
            '',
            $this->buildSummaryBlock([
                'working_days' => $this->formatNumber($data['total_days']),
                'present'      => "✅ {$this->formatNumber($data['present'])}",
                'absent'       => "❌ {$this->formatNumber($data['absent'])}",
                'late'         => "⏰ {$this->formatNumber($data['late'])}",
                'attendance'   => "{$statusEmoji} {$this->formatPercentage($data['percentage'])}",
            ]),
        ]);
    }
}
