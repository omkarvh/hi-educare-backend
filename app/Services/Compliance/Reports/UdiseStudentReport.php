<?php

namespace App\Services\Compliance\Reports;

use App\Models\School;
use App\Models\Student;
use App\Models\StudentCategory;
use App\Services\Compliance\FieldLayerService;

/** UDISE+ student data export (verify columns against the current official template). */
class UdiseStudentReport extends BaseGovernmentReport
{
    public function key(): string
    {
        return 'udise_student';
    }

    public function label(): string
    {
        return 'UDISE+ Student Data';
    }

    public function description(): string
    {
        return 'Student master in UDISE+ column order — APAAR, Aadhaar, PEN, category, CWSN, minority.';
    }

    public function appliesTo(): string
    {
        return 'student';
    }

    public function columns(): array
    {
        return [
            'Admission No', 'APAAR ID', 'SR Number', 'Name', 'Gender', 'Date of Birth',
            'Class', 'Section', 'Category', 'Religion', 'CWSN', 'Minority',
            'Aadhaar', 'PEN', 'Mother Tongue', 'Father Name', 'Mother Name', 'Mobile',
        ];
    }

    public function rows(School $school): iterable
    {
        $categories = StudentCategory::where('school_id', $school->id)->pluck('name', 'id')->all();
        /** @var FieldLayerService $fields */
        $fields = app(FieldLayerService::class);

        $query = Student::where('school_id', $school->id)
            ->with(['currentSession.schoolClass', 'currentSession.section'])
            ->orderBy('first_name');

        foreach ($query->cursor()->chunk(500) as $chunk) {
            $eav = $fields->bulkCustomValues($school, 'student', $chunk->pluck('id')->all());
            foreach ($chunk as $s) {
                $sess = $s->currentSession;
                yield [
                    $s->admission_no,
                    $s->apaar_id,
                    $s->sr_number,
                    trim($s->first_name . ' ' . $s->last_name),
                    ucfirst((string) $s->gender),
                    optional($s->date_of_birth)->format('Y-m-d'),
                    optional(optional($sess)->schoolClass)->name,
                    optional(optional($sess)->section)->name,
                    $categories[$s->student_category_id] ?? null,
                    $s->religion,
                    $eav[$s->id]['cwsn_type'] ?? null,
                    $eav[$s->id]['minority_group'] ?? null,
                    $s->national_id_number,
                    $s->pen_number,
                    $s->mother_tongue,
                    $s->father_name,
                    $s->mother_name,
                    $s->father_phone ?: $s->student_phone,
                ];
            }
        }
    }
}
