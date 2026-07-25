<?php

declare(strict_types=1);

namespace App\Services\IntentEngine\Handlers\Attendance;

use App\Models\StudentAttendance;
use App\Models\User;
use App\Services\IntentEngine\Contracts\AbstractIntentHandler;
use App\Services\IntentEngine\ExtractedParams;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class AttendanceTrendHandler extends AbstractIntentHandler
{
    public function name(): string
    {
        return 'attendance.trend';
    }

    public function description(): string
    {
        return 'View monthly attendance trends over the academic session';
    }

    public function domain(): string
    {
        return 'attendance';
    }

    public function keywords(): array
    {
        return ['attendance'];
    }

    public function requiredContext(): array
    {
        return ['trend', 'trends', 'history', 'over time', 'monthly', 'graph', 'chart'];
    }

    public function priority(): int
    {
        return 60;
    }

    public function execute(ExtractedParams $params, User $user, int $schoolId, string $portal): array
    {
        if ($this->isParentPortal($portal)) {
            return ['error' => 'Attendance trends are only available for school staff.'];
        }

        $session = $this->getCurrentSession($schoolId);
        if (!$session) {
            return ['error' => 'No active academic session found.'];
        }

        $query = StudentAttendance::where('school_id', $schoolId)
            ->whereBetween('attendance_date', [$session->start_date, $session->end_date]);

        if ($params->hasClasses()) {
            $query->whereIn('school_class_id', $params->classIds());
        }

        // Group by month
        $trends = $query->select(
            DB::raw('YEAR(attendance_date) as year'),
            DB::raw('MONTH(attendance_date) as month'),
            DB::raw('COUNT(*) as total'),
            DB::raw("SUM(CASE WHEN status = 'Present' THEN 1 ELSE 0 END) as present")
        )
        ->groupBy('year', 'month')
        ->orderBy('year')
        ->orderBy('month')
        ->get();

        if ($trends->isEmpty()) {
            return ['error' => 'No attendance data found for the current session.'];
        }

        $data = [];
        foreach ($trends as $t) {
            $date = Carbon::create($t->year, $t->month, 1);
            $percentage = $t->total > 0 ? round(($t->present / $t->total) * 100, 1) : 0;
            
            $data[] = [
                'month'      => $date->format('M Y'),
                'percentage' => $percentage,
            ];
        }

        return [
            'session'      => $session->name,
            'data'         => $data,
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

        $lines = [
            "📈 **Monthly Attendance Trend**",
            "📅 **Session:** {$data['session']} • 🏫 **Filter:** {$data['class_filter']}",
            '',
        ];

        // Draw a simple markdown bar chart
        foreach ($data['data'] as $point) {
            $barLength = (int) round($point['percentage'] / 5); // 1 block per 5%
            $bar = str_repeat('█', $barLength);
            $empty = str_repeat('░', 20 - $barLength);
            
            $lines[] = "`" . str_pad($point['month'], 8) . "` | {$bar}{$empty} **{$point['percentage']}%**";
        }

        return implode("\n", $lines);
    }
}
