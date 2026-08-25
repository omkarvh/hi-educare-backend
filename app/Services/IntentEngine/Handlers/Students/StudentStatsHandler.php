<?php

declare(strict_types=1);

namespace App\Services\IntentEngine\Handlers\Students;

use App\Models\AcademicSession;
use App\Models\Student;
use App\Models\User;
use App\Services\IntentEngine\Contracts\AbstractIntentHandler;
use App\Services\IntentEngine\ExtractedParams;
use Illuminate\Support\Facades\DB;

/**
 * Handles student statistics queries:
 *   - "How many students enrolled?"
 *   - "Student count"
 *   - "Total students in school"
 *   - "Student stats"
 *   - "Enrollment statistics"
 */
class StudentStatsHandler extends AbstractIntentHandler
{
    public function name(): string
    {
        return 'students.stats';
    }

    public function description(): string
    {
        return 'View student enrollment statistics — total count, gender split, class-wise breakdown';
    }

    public function domain(): string
    {
        return 'students';
    }

    public function keywords(): array
    {
        return ['student', 'students', 'enrollment', 'enrolled'];
    }

    public function requiredContext(): array
    {
        return ['count', 'total', 'stats', 'statistics', 'how many', 'number', 'strength'];
    }

    public function priority(): int
    {
        return 45;
    }

    public function execute(ExtractedParams $params, User $user, int $schoolId, string $portal): array
    {
        if ($this->isParentPortal($portal)) {
            return ['info' => 'Student statistics are available for school administrators only.'];
        }

        $school = $this->getSchool($schoolId);
        $currentSession = $this->getCurrentSession($schoolId);

        $totalActive = Student::where('school_id', $schoolId)
            ->where('status', 'active')
            ->count();

        // Gender split
        $genderSplit = Student::where('school_id', $schoolId)
            ->where('status', 'active')
            ->select('gender', DB::raw('COUNT(*) as count'))
            ->groupBy('gender')
            ->pluck('count', 'gender')
            ->toArray();

        // Class-wise breakdown (top 15)
        $classWise = DB::table('students')
            ->join('student_session', 'students.id', '=', 'student_session.student_id')
            ->join('school_classes', 'student_session.school_class_id', '=', 'school_classes.id')
            ->join('sections', 'student_session.section_id', '=', 'sections.id')
            ->where('students.school_id', $schoolId)
            ->where('students.status', 'active');

        if ($currentSession) {
            $classWise = $classWise->where('student_session.academic_session_id', $currentSession->id);
        }

        $classWise = $classWise
            ->select(
                'school_classes.name as class_name',
                'sections.name as section_name',
                DB::raw('COUNT(*) as count')
            )
            ->groupBy('school_classes.name', 'sections.name')
            ->orderByRaw('MIN(' . \App\Models\SchoolClass::levelOrderSql() . ')')
            ->orderBy('school_classes.name')->orderBy('sections.name')
            ->limit(20)
            ->get()
            ->map(fn($row) => [
                'class'   => "{$row->class_name} ({$row->section_name})",
                'count'   => $row->count,
            ])
            ->toArray();

        // Category split (if categories exist)
        $categorySplit = Student::where('school_id', $schoolId)
            ->where('status', 'active')
            ->whereNotNull('student_category_id')
            ->join('student_categories', 'students.student_category_id', '=', 'student_categories.id')
            ->select('student_categories.name', DB::raw('COUNT(*) as count'))
            ->groupBy('student_categories.name')
            ->pluck('count', 'name')
            ->toArray();

        return [
            'total_active'     => $totalActive,
            'academic_session' => $currentSession?->name ?? 'N/A',
            'gender_split'     => $genderSplit,
            'class_breakdown'  => $classWise,
            'category_split'   => $categorySplit,
        ];
    }

    public function formatResponse(array $data, ExtractedParams $params): string
    {
        if (isset($data['info'])) {
            return "ℹ️ {$data['info']}";
        }

        $lines = [
            '🎓 **Student Enrollment Statistics**',
            '',
            "📅 **Session:** {$data['academic_session']}",
            "👥 **Total Active Students:** **{$this->formatNumber($data['total_active'])}**",
            '',
        ];

        // Gender split
        if (!empty($data['gender_split'])) {
            $lines[] = '**Gender Distribution:**';

            foreach ($data['gender_split'] as $gender => $count) {
                $emoji = match (strtolower((string) $gender)) {
                    'male'   => '👦',
                    'female' => '👧',
                    default  => '👤',
                };
                $lines[] = "- {$emoji} {$gender}: **{$this->formatNumber($count)}**";
            }

            $lines[] = '';
        }

        // Class-wise breakdown
        if (!empty($data['class_breakdown'])) {
            $lines[] = '**📊 Class-wise Breakdown:**';
            $headers = ['Class (Section)', 'Students'];
            $rows = array_map(fn(array $item) => [
                $item['class'],
                (string) $item['count'],
            ], array_slice($data['class_breakdown'], 0, 15));

            $lines[] = $this->buildMarkdownTable($headers, $rows);

            if (count($data['class_breakdown']) > 15) {
                $lines[] = '_...and more classes._';
            }
        }

        // Category split
        if (!empty($data['category_split'])) {
            $lines[] = '';
            $lines[] = '**🏷️ Category Split:**';

            foreach ($data['category_split'] as $category => $count) {
                $lines[] = "- {$category}: {$this->formatNumber($count)}";
            }
        }

        return implode("\n", $lines);
    }
}
