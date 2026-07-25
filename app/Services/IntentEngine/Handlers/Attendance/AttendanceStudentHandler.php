<?php

declare(strict_types=1);

namespace App\Services\IntentEngine\Handlers\Attendance;

use App\Models\Student;
use App\Models\StudentAttendance;
use App\Models\User;
use App\Services\IntentEngine\Contracts\AbstractIntentHandler;
use App\Services\IntentEngine\ExtractedParams;

class AttendanceStudentHandler extends AbstractIntentHandler
{
    public function name(): string
    {
        return 'attendance.student';
    }

    public function description(): string
    {
        return 'View attendance for a specific student';
    }

    public function domain(): string
    {
        return 'attendance';
    }

    public function keywords(): array
    {
        return ['attendance', 'present', 'absent', 'late'];
    }

    public function priority(): int
    {
        return 75; // High priority if student is extracted
    }

    public function execute(ExtractedParams $params, User $user, int $schoolId, string $portal): array
    {
        if ($this->isParentPortal($portal)) {
            // Parent portal has its own logic in AttendanceSummaryHandler
            return [];
        }

        if (!$params->hasStudents()) {
            return ['error' => 'Please provide a student name to look up their attendance.'];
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

        $dateRange = $params->getEffectiveDateRange();

        $records = StudentAttendance::where('student_id', $student->id)
            ->whereBetween('attendance_date', [$dateRange->start, $dateRange->end])
            ->orderByDesc('attendance_date')
            ->get();

        $totalDays = $records->count();
        $presentDays = $records->where('status', 'Present')->count();
        $absentDays = $records->where('status', 'Absent')->count();
        $lateDays = $records->where('status', 'Late')->count();

        $recent = $records->take(5);

        return [
            'student_name' => trim("{$student->first_name} {$student->last_name}"),
            'admission_no' => $student->admission_no,
            'period'       => $dateRange->label,
            'total_days'   => $totalDays,
            'present'      => $presentDays,
            'absent'       => $absentDays,
            'late'         => $lateDays,
            'percentage'   => $totalDays > 0 ? round(($presentDays / $totalDays) * 100, 1) : 0,
            'recent'       => $recent->map(fn($r) => [
                'date'   => $r->attendance_date->format('d M (D)'),
                'status' => $r->status,
                'remark' => $r->remark,
            ])->toArray(),
        ];
    }

    public function formatResponse(array $data, ExtractedParams $params): string
    {
        if (empty($data)) {
            return '';
        }

        if (isset($data['error'])) {
            return "⚠️ {$data['error']}"; // Show the error to the user if one occurred
        }

        $statusEmoji = $data['percentage'] >= 90 ? '🟢' : ($data['percentage'] >= 75 ? '🟡' : '🔴');

        $lines = [
            "📋 **Attendance for {$data['student_name']}** (Adm: {$data['admission_no']}) — {$data['period']}",
            '',
            $this->buildSummaryBlock([
                'working_days' => $this->formatNumber($data['total_days']),
                'present'      => "✅ {$this->formatNumber($data['present'])}",
                'absent'       => "❌ {$this->formatNumber($data['absent'])}",
                'late'         => "⏰ {$this->formatNumber($data['late'])}",
                'attendance'   => "{$statusEmoji} {$this->formatPercentage($data['percentage'])}",
            ]),
            '',
        ];

        if (!empty($data['recent'])) {
            $lines[] = "**Recent History:**";
            foreach ($data['recent'] as $r) {
                $emoji = match ($r['status']) {
                    'Present' => '✅',
                    'Absent'  => '❌',
                    'Late'    => '⏰',
                    'Leave'   => '📝',
                    default   => '⬜',
                };
                $remark = !empty($r['remark']) ? " - _{$r['remark']}_" : '';
                $lines[] = "- {$r['date']}: {$emoji} {$r['status']}{$remark}";
            }
        }

        return implode("\n", $lines);
    }
}
