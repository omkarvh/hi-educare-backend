<?php

declare(strict_types=1);

namespace App\Services\IntentEngine\Handlers\Exams;

use App\Models\StudentUploadedMarksheet;
use App\Models\User;
use App\Services\IntentEngine\Contracts\AbstractIntentHandler;
use App\Services\IntentEngine\ExtractedParams;

class ExamResultsHandler extends AbstractIntentHandler
{
    public function name(): string
    {
        return 'exams.results';
    }

    public function description(): string
    {
        return 'View published exam results and marksheets';
    }

    public function domain(): string
    {
        return 'exams';
    }

    public function keywords(): array
    {
        return ['result', 'results', 'marks', 'marksheet', 'report card', 'grade', 'grades'];
    }

    public function priority(): int
    {
        return 45;
    }

    public function execute(ExtractedParams $params, User $user, int $schoolId, string $portal): array
    {
        $session = $this->getCurrentSession($schoolId);
        if (!$session) {
            return ['error' => 'No active academic session found.'];
        }

        $query = StudentUploadedMarksheet::where('student_uploaded_marksheets.school_id', $schoolId)
            ->where('student_uploaded_marksheets.is_published', true)
            ->join('exams', 'student_uploaded_marksheets.exam_id', '=', 'exams.id')
            ->join('students', 'student_uploaded_marksheets.student_id', '=', 'students.id')
            ->where('exams.academic_session_id', $session->id)
            ->orderBy('student_uploaded_marksheets.created_at', 'desc');

        if ($this->isParentPortal($portal)) {
            $studentIds = $this->resolveParentStudentIds($user, $schoolId);
            if (empty($studentIds)) {
                return ['error' => 'No student profile found to fetch exam results.'];
            }
            $query->whereIn('student_uploaded_marksheets.student_id', $studentIds);
        } elseif ($params->hasStudents()) {
            // Admin searching for a specific student's marks
            $searchName = $params->students[0]['name'];
            $query->where(function ($q) use ($searchName) {
                $q->where('students.first_name', 'like', "%{$searchName}%")
                  ->orWhere('students.last_name', 'like', "%{$searchName}%")
                  ->orWhereRaw("CONCAT(students.first_name, ' ', students.last_name) LIKE ?", ["%{$searchName}%"])
                  ->orWhere('students.admission_no', $searchName);
            });
        } else {
            return ['error' => 'Please specify a student name to view their results.'];
        }

        $marksheets = $query->select(
            'exams.name as exam_name',
            'students.first_name',
            'students.last_name',
            'students.admission_no',
            'student_uploaded_marksheets.title',
            'student_uploaded_marksheets.file_path',
            'student_uploaded_marksheets.created_at'
        )->limit(10)->get();

        if ($marksheets->isEmpty()) {
            return ['error' => 'No published exam results found.'];
        }

        // Group by student
        $grouped = [];
        foreach ($marksheets as $m) {
            $studentName = trim("{$m->first_name} {$m->last_name}");
            
            if (!isset($grouped[$studentName])) {
                $grouped[$studentName] = [];
            }
            
            $grouped[$studentName][] = [
                'exam'  => $m->exam_name,
                'title' => $m->title ?? $m->exam_name . ' Marksheet',
                'date'  => $m->created_at->format('d M Y'),
                'url'   => \App\Support\Media::url($m->file_path),
            ];
        }

        return [
            'data' => $grouped,
        ];
    }

    public function formatResponse(array $data, ExtractedParams $params): string
    {
        if (isset($data['error'])) {
            return "📄 {$data['error']}";
        }

        $lines = ["📄 **Published Exam Results**\n"];

        foreach ($data['data'] as $studentName => $results) {
            $lines[] = "### 👤 {$studentName}";
            
            $headers = ['Date', 'Exam', 'Marksheet'];
            $rows = array_map(fn($r) => [
                $r['date'],
                $r['exam'],
                "[📥 Download/View]({$r['url']})",
            ], $results);

            $lines[] = $this->buildMarkdownTable($headers, $rows);
            $lines[] = '';
        }

        return implode("\n", $lines);
    }
}
