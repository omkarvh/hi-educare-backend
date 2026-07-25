<?php

declare(strict_types=1);

namespace App\Services\IntentEngine\Handlers\Students;

use App\Models\Student;
use App\Models\User;
use App\Services\IntentEngine\Contracts\AbstractIntentHandler;
use App\Services\IntentEngine\ExtractedParams;

class StudentSearchHandler extends AbstractIntentHandler
{
    public function name(): string
    {
        return 'students.search';
    }

    public function description(): string
    {
        return 'Search for a specific student and view their profile';
    }

    public function domain(): string
    {
        return 'students';
    }

    public function keywords(): array
    {
        return ['student', 'profile', 'find', 'search', 'who is', 'details of'];
    }

    public function priority(): int
    {
        return 75; // High priority if student entities are found
    }

    public function requiredContext(): array
    {
        // Require at least some intent to look at a student
        return [];
    }

    public function execute(ExtractedParams $params, User $user, int $schoolId, string $portal): array
    {
        if ($this->isParentPortal($portal)) {
            return ['error' => 'Student search is not available in the parent portal.'];
        }

        if (!$params->hasStudents()) {
            // This handler should only really trigger if we found student names,
            // but IntentClassifier might match keywords. If no names extracted, bail.
            return ['error' => 'Please provide a student name to search for.'];
        }

        // Take the first extracted student name
        $searchName = $params->students[0]['name'];

        $query = Student::where('students.school_id', $schoolId)
            ->join('student_session', 'students.id', '=', 'student_session.student_id')
            ->join('school_classes', 'student_session.school_class_id', '=', 'school_classes.id')
            ->join('sections', 'student_session.section_id', '=', 'sections.id')
            ->where(function ($q) use ($searchName) {
                $q->where('students.first_name', 'like', "%{$searchName}%")
                  ->orWhere('students.last_name', 'like', "%{$searchName}%")
                  ->orWhereRaw("CONCAT(students.first_name, ' ', students.last_name) LIKE ?", ["%{$searchName}%"])
                  ->orWhere('students.admission_no', $searchName);
            });

        $currentSession = $this->getCurrentSession($schoolId);
        if ($currentSession) {
            $query->where('student_session.academic_session_id', $currentSession->id);
        }

        if ($params->hasClasses()) {
            $query->whereIn('student_session.school_class_id', $params->classIds());
        }

        $students = $query->select(
            'students.id',
            'students.admission_no',
            'students.first_name',
            'students.last_name',
            'students.gender',
            'students.father_name',
            'students.father_phone',
            'students.status',
            'school_classes.name as class_name',
            'sections.name as section_name'
        )
        ->limit(5)
        ->get();

        if ($students->isEmpty()) {
            return ['error' => "Could not find any student matching \"{$searchName}\"."];
        }

        return [
            'search_term' => $searchName,
            'count'       => $students->count(),
            'data'        => $students->map(fn($s) => [
                'id'        => $s->id,
                'adm_no'    => $s->admission_no,
                'name'      => trim("{$s->first_name} {$s->last_name}"),
                'gender'    => $s->gender,
                'class'     => "{$s->class_name} ({$s->section_name})",
                'father'    => $s->father_name ?? 'N/A',
                'phone'     => $s->father_phone ?? 'N/A',
                'status'    => ucfirst($s->status ?? 'active'),
            ])->toArray(),
        ];
    }

    public function formatResponse(array $data, ExtractedParams $params): string
    {
        if (isset($data['error'])) {
            return "❌ {$data['error']}";
        }

        $lines = [
            "🔍 **Student Search Results for \"{$data['search_term']}\"**",
            '',
        ];

        if ($data['count'] === 1) {
            $s = $data['data'][0];
            $emoji = strtolower($s['gender'] ?? '') === 'female' ? '👧' : '👦';
            $statusIcon = $s['status'] === 'Active' ? '🟢' : '🔴';

            $lines[] = "{$emoji} **{$s['name']}**";
            $lines[] = $this->buildSummaryBlock([
                'class'         => "🏫 {$s['class']}",
                'admission_no'  => "🆔 {$s['adm_no']}",
                'status'        => "{$statusIcon} {$s['status']}",
                'father'        => "👨 {$s['father']}",
                'contact'       => "📞 {$s['phone']}",
            ]);
            $lines[] = "[View Full Profile](/school/students/{$s['id']})";
        } else {
            $lines[] = "Found {$data['count']} matching students:";
            $lines[] = '';

            $headers = ['Adm No', 'Name', 'Class', 'Father', 'Status'];
            $rows = array_map(fn($s) => [
                $s['adm_no'],
                "**[{$s['name']}](/school/students/{$s['id']})**",
                $s['class'],
                $s['father'],
                $s['status'] === 'Active' ? '🟢 Active' : "🔴 {$s['status']}",
            ], $data['data']);

            $lines[] = $this->buildMarkdownTable($headers, $rows);
        }

        return implode("\n", $lines);
    }
}
