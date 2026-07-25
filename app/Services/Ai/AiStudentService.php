<?php

namespace App\Services\Ai;

use App\Models\School;
use App\Models\Student;
use App\Models\AcademicSession;
use Illuminate\Support\Facades\DB;

class AiStudentService
{
    /**
     * Get Student Enrollment Statistics.
     */
    public function getStudentStats(School $school): array
    {
        $currentSession = AcademicSession::where('school_id', $school->id)->where('is_current', true)->first();
        
        $totalStudents = Student::where('school_id', $school->id)->count();
        $genderSplit = Student::where('school_id', $school->id)
            ->select('gender', DB::raw('count(*) as total'))
            ->groupBy('gender')
            ->pluck('total', 'gender')
            ->toArray();

        // Class-wise breakdown (Sample top 10 to avoid token overflow)
        $classWise = Student::where('school_id', $school->id)
            ->join('class_sections', 'students.class_section_id', '=', 'class_sections.id')
            ->join('school_classes', 'class_sections.class_id', '=', 'school_classes.id')
            ->join('sections', 'class_sections.section_id', '=', 'sections.id')
            ->select('school_classes.class_name', 'sections.section_name', DB::raw('count(*) as total'))
            ->groupBy('school_classes.class_name', 'sections.section_name')
            ->orderBy('school_classes.class_name')
            ->limit(15)
            ->get()
            ->map(fn($item) => "{$item->class_name} ({$item->section_name}): {$item->total}")
            ->toArray();

        return [
            'academic_session' => $currentSession?->name ?? 'N/A',
            'total_students' => $totalStudents,
            'gender_distribution' => $genderSplit,
            'class_breakdown_sample' => $classWise
        ];
    }

    /**
     * Get Student Behavior Analytics (Placeholder for future expansion)
     */
    public function getStudentBehaviourStats(School $school): array
    {
        // Future: Implement behavior log analysis
        return [
            'message' => 'Behavioral analytics module is currently under development.',
            'available_metrics' => ['Incidents per class', 'Top merits', 'Recent expulsions']
        ];
    }
    /**
     * Search for a student by name and return details.
     */
    public function searchStudent(School $school, string $nameQuery): array
    {
        $students = Student::where('school_id', $school->id)
            ->where(function($q) use ($nameQuery) {
                 $q->where('first_name', 'like', "%{$nameQuery}%")
                   ->orWhere('last_name', 'like', "%{$nameQuery}%")
                   ->orWhere(DB::raw("CONCAT(first_name, ' ', last_name)"), 'like', "%{$nameQuery}%");
            })
            ->with(['currentSession.schoolClass', 'currentSession.section'])
            ->limit(3)
            ->get();

        if ($students->isEmpty()) {
            return ['message' => "No student found matching '{$nameQuery}'."];
        }

        return $students->map(fn($s) => [
            'name' => "{$s->first_name} {$s->last_name}",
            'admission_no' => $s->admission_no,
            'class' => ($s->currentSession?->schoolClass->class_name ?? 'N/A') . ' (' . ($s->currentSession?->section->section_name ?? 'N/A') . ')',
            'father_name' => $s->father_name,
            'contact' => $s->mobileno,
            'gender' => $s->gender,
            'dob' => $s->dob,
            'dob' => $s->dob,
            'current_address' => $s->current_address,
            'total_due' => ($school->currency_symbol ?? '') . number_format(\App\Models\StudentFee::where('student_id', $s->id)->sum('due_amount'), 2)
        ])->toArray();
    }

    /**
     * Get list of new admissions in the last 30 days.
     */
    public function getNewAdmissions(School $school): array
    {
        $newStudents = Student::where('school_id', $school->id)
            ->where('created_at', '>=', \Carbon\Carbon::now()->subDays(30))
            ->with(['currentSession.schoolClass', 'currentSession.section'])
            ->latest('created_at')
            ->limit(10)
            ->get()
            ->map(fn($s) => [
                'name' => "{$s->first_name} {$s->last_name}",
                'class' => ($s->currentSession?->schoolClass->class_name ?? 'N/A') . ' (' . ($s->currentSession?->section->section_name ?? 'N/A') . ')',
                'admission_date' => $s->created_at->format('d M Y')
            ])->toArray();

        return [
            'count' => count($newStudents),
            'period' => 'Last 30 Days',
            'list' => $newStudents
        ];
    }

    /**
     * Get students in a specific class/section.
     */
    public function getStudentsByClass(School $school, string $classQuery): array
    {
        $students = Student::where('school_id', $school->id)
            ->where(function($q) use ($classQuery) {
                $q->whereHas('currentSession.schoolClass', function($subQ) use ($classQuery) {
                    $subQ->where('class_name', 'like', "%{$classQuery}%");
                })
                ->orWhereHas('currentSession.section', function($subQ) use ($classQuery) {
                    $subQ->where('section_name', 'like', "%{$classQuery}%");
                });
            })
            ->with(['currentSession.schoolClass', 'currentSession.section'])
            ->limit(20)
            ->get()
            ->map(fn($s) => "{$s->first_name} {$s->last_name} (" . ($s->currentSession?->schoolClass->class_name ?? 'N/A') . " - " . ($s->currentSession?->section->section_name ?? 'N/A') . ")")
            ->toArray();

        return [
            'query' => $classQuery,
            'count' => count($students),
            'sample_list' => $students
        ];
    }
}
