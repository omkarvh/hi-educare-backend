<?php

namespace App\Services;

use App\Models\CbcAssessmentRecord;
use App\Models\CbcCompetency;
use App\Models\CbcStrand;
use App\Models\Student;
use App\Models\StudentCompetencyScore;
use App\Models\Subject;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Auth;

class CbcReportService
{
    /**
     * Generate the report data for a student in a given academic session.
     *
     * @return array{
     *   student: Student,
     *   school: \App\Models\School,
     *   session: \App\Models\AcademicSession,
     *   classTeacher: \App\Models\Staff|null,
     *   academics: array<int, array{subject: Subject, strands: array}>,
     *   competencies: \Illuminate\Database\Eloquent\Collection,
     * }
     */
    public function generateReportData(Student $student, int $sessionId): array
    {
        $school = Auth::user()->school;
        $session = \App\Models\AcademicSession::find($sessionId);

        // Get student's current section for this session
        $studentSession = $student->sessions()->where('academic_session_id', $sessionId)->first();
        $section = $studentSession?->section;

        // Try to find a class teacher (Coordinator or first assigned teacher)
        $classTeacher = null;
        if ($section) {
            $classTeacher = \App\Models\Staff::whereHas('assignedSections', fn($q) => $q->where('section_id', $section->id))
                ->first();
        }

        // Get all subjects the student takes
        $subjects = Subject::orderBy('name')->get()
            ->filter(fn(Subject $s) => $student->takesSubject($s->id));

        $academics = [];

        foreach ($subjects as $subject) {
            $strands = CbcStrand::where('subject_id', $subject->id)
                ->with('subStrands')
                ->get();

            $strandData = [];
            foreach ($strands as $strand) {
                $subStrandData = [];
                foreach ($strand->subStrands as $subStrand) {
                    // Get all assessment records for this sub-strand and student
                    $records = CbcAssessmentRecord::where('student_id', $student->id)
                        ->where('cbc_sub_strand_id', $subStrand->id)
                        ->whereHas('assessment', function ($q) use ($subject) {
                            $q->where('subject_id', $subject->id);
                        })
                        ->get();

                    $avgRating = $records->avg('rating');

                    $subStrandData[] = [
                        'sub_strand' => $subStrand,
                        'average_rating' => $avgRating ? round($avgRating, 1) : null,
                        'total_assessments' => $records->count(),
                    ];
                }

                $strandData[] = [
                    'strand' => $strand,
                    'sub_strands' => $subStrandData,
                ];
            }

            if (!empty($strandData)) {
                $academics[] = [
                    'subject' => $subject,
                    'strands' => $strandData,
                ];
            }
        }

        // Get competency scores
        $competencies = StudentCompetencyScore::where('student_id', $student->id)
            ->where('academic_session_id', $sessionId)
            ->with('competency')
            ->get();

        return [
            'student' => $student,
            'school' => $school,
            'session' => $session,
            'section' => $section,
            'classTeacher' => $classTeacher,
            'academics' => $academics,
            'competencies' => $competencies,
        ];
    }

    /**
     * Generate a PDF report for a student.
     */
    public function generatePdf(Student $student, int $sessionId): \Barryvdh\DomPDF\PDF
    {
        $data = $this->generateReportData($student, $sessionId);

        return Pdf::loadView('school.cbc.reports.pdf_template', $data)
            ->setPaper('a4', 'portrait');
    }

    /**
     * Generate a bulk PDF report for multiple students.
     *
     * @param \Illuminate\Database\Eloquent\Collection<int, \App\Models\Student> $students
     */
    public function generateBulkPdf(\Illuminate\Database\Eloquent\Collection $students, int $sessionId): \Barryvdh\DomPDF\PDF
    {
        $reports = [];
        foreach ($students as $student) {
            $reports[] = $this->generateReportData($student, $sessionId);
        }

        return Pdf::loadView('school.cbc.reports.bulk_pdf_template', ['reports' => $reports])
            ->setPaper('a4', 'portrait');
    }
}
