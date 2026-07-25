<?php

declare(strict_types=1);

namespace App\Services\Assessment;

use App\Models\AssessmentOccurrence;
use Barryvdh\DomPDF\Facade\Pdf;
use Barryvdh\DomPDF\PDF as PdfInstance;
use Illuminate\Support\Collection;

/**
 * Builds the class marksheet PDF for a single assessment sitting.
 * Thin wrapper over DomPDF so the controller stays declarative and the
 * presentation can evolve (e.g. a per-student subject-to-date sheet) without
 * touching call sites.
 */
class MarksheetPdf
{
    /**
     * @param  Collection<int, \App\Models\Student>  $students
     */
    public function forOccurrence(AssessmentOccurrence $occurrence, Collection $students): PdfInstance
    {
        $occurrence->loadMissing('assessment.subject', 'assessment.schoolClass', 'assessment.section', 'school');
        $assessment = $occurrence->assessment;

        $results = $occurrence->results()->get()->keyBy('student_id');

        $rows = $students->map(function ($student) use ($results) {
            $result = $results->get($student->id);

            return [
                'name'       => $student->full_name,
                'roll_no'    => $student->roll_no,
                'absent'     => $result?->attendance_status === 'absent',
                'marks'      => $result?->marks_obtained,
                'percentage' => $result?->percentage,
            ];
        });

        $entered = $rows->whereNotNull('marks')->where('absent', false);
        $stats = [
            'count'   => $entered->count(),
            'average' => $entered->isNotEmpty() ? round($entered->avg('marks'), 2) : null,
            'highest' => $entered->isNotEmpty() ? $entered->max('marks') : null,
            'lowest'  => $entered->isNotEmpty() ? $entered->min('marks') : null,
        ];

        return Pdf::loadView('school.assessment.marks.marksheet_pdf', [
            'occurrence' => $occurrence,
            'assessment' => $assessment,
            'rows'       => $rows,
            'stats'      => $stats,
        ])->setPaper('a4', 'portrait');
    }
}
