<?php

declare(strict_types=1);

namespace App\Services\IntentEngine\Handlers\Exams;

use App\Models\ExamSchedule;
use App\Models\User;
use App\Services\IntentEngine\Contracts\AbstractIntentHandler;
use App\Services\IntentEngine\ExtractedParams;
use Carbon\Carbon;

class ExamScheduleHandler extends AbstractIntentHandler
{
    public function name(): string
    {
        return 'exams.schedule';
    }

    public function description(): string
    {
        return 'View upcoming exam schedules and timetables';
    }

    public function domain(): string
    {
        return 'exams';
    }

    public function keywords(): array
    {
        return ['exam', 'exams', 'test', 'tests', 'schedule', 'timetable', 'date sheet'];
    }

    public function priority(): int
    {
        return 40;
    }

    public function execute(ExtractedParams $params, User $user, int $schoolId, string $portal): array
    {
        $session = $this->getCurrentSession($schoolId);
        if (!$session) {
            return ['error' => 'No active academic session found.'];
        }

        $query = ExamSchedule::where('exam_schedules.school_id', $schoolId)
            ->join('exams', 'exam_schedules.exam_id', '=', 'exams.id')
            ->join('school_classes', 'exam_schedules.school_class_id', '=', 'school_classes.id')
            ->join('subjects', 'exam_schedules.subject_id', '=', 'subjects.id')
            ->where('exams.academic_session_id', $session->id)
            ->where('exam_schedules.exam_date', '>=', Carbon::today())
            ->orderBy('exam_schedules.exam_date', 'asc')
            ->orderBy('exam_schedules.start_time', 'asc');

        // Parent portal restricts to their child's class
        if ($this->isParentPortal($portal)) {
            $studentIds = $this->resolveParentStudentIds($user, $schoolId);
            if (empty($studentIds)) {
                return ['error' => 'No student profile found to fetch exam schedule.'];
            }
            
            $student = \App\Models\Student::find($studentIds[0]);
            if ($student) {
                // Get active class from session
                // Student's enrolment rows live on sessions() — there is no
                // studentSessions() relation on the model.
                $studentSession = $student->sessions()
                    ->where('academic_session_id', $session->id)
                    ->first();
                
                if ($studentSession) {
                    $query->where('exam_schedules.school_class_id', $studentSession->school_class_id);
                }
            }
        } elseif ($params->hasClasses()) {
            $query->whereIn('exam_schedules.school_class_id', $params->classIds());
        }

        $schedules = $query->select(
            'exams.name as exam_name',
            'school_classes.name as class_name',
            'subjects.name as subject_name',
            'exam_schedules.exam_date',
            'exam_schedules.start_time',
            'exam_schedules.end_time',
            'exam_schedules.room_number'
        )->get();

        if ($schedules->isEmpty()) {
            return ['error' => 'No upcoming exams scheduled.'];
        }

        // Group by exam then class
        $grouped = [];
        foreach ($schedules as $s) {
            $examName = $s->exam_name;
            $className = $s->class_name;
            
            if (!isset($grouped[$examName])) {
                $grouped[$examName] = [];
            }
            if (!isset($grouped[$examName][$className])) {
                $grouped[$examName][$className] = [];
            }
            
            // Format times properly - standardizing what might come back from DB
            $startTime = is_string($s->start_time) ? Carbon::parse($s->start_time)->format('h:i A') : 'N/A';
            $endTime = is_string($s->end_time) ? Carbon::parse($s->end_time)->format('h:i A') : 'N/A';
            
            $grouped[$examName][$className][] = [
                'subject' => $s->subject_name,
                'date'    => Carbon::parse($s->exam_date)->format('d M Y (D)'),
                'time'    => "{$startTime} - {$endTime}",
                'room'    => $s->room_number ?? 'TBA',
            ];
        }

        return [
            'data'         => $grouped,
            'is_parent'    => $this->isParentPortal($portal),
            'class_filter' => $params->hasClasses() && !$this->isParentPortal($portal)
                ? implode(', ', array_column($params->classes, 'name'))
                : null,
        ];
    }

    public function formatResponse(array $data, ExtractedParams $params): string
    {
        if (isset($data['error'])) {
            return "📝 {$data['error']}";
        }

        $lines = ["📝 **Upcoming Exam Schedules**\n"];
        
        if ($data['class_filter']) {
            $lines[] = "🏫 **Filtered by:** {$data['class_filter']}\n";
        }

        foreach ($data['data'] as $examName => $classes) {
            $lines[] = "### 📋 {$examName}";
            
            foreach ($classes as $className => $schedules) {
                if (!$data['is_parent']) {
                    $lines[] = "**Class: {$className}**";
                }
                
                $headers = ['Date', 'Subject', 'Time', 'Room'];
                $rows = array_map(fn($s) => [
                    $s['date'],
                    "**{$s['subject']}**",
                    $s['time'],
                    $s['room'],
                ], $schedules);

                $lines[] = $this->buildMarkdownTable($headers, $rows);
                $lines[] = '';
            }
        }

        return implode("\n", $lines);
    }
}
