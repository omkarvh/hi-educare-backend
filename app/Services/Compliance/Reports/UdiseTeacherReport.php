<?php

namespace App\Services\Compliance\Reports;

use App\Models\School;
use App\Models\Staff;
use App\Services\Compliance\FieldLayerService;

/** UDISE+ teacher/staff data export (verify against the current official template). */
class UdiseTeacherReport extends BaseGovernmentReport
{
    public function key(): string
    {
        return 'udise_teacher';
    }

    public function label(): string
    {
        return 'UDISE+ Teacher Data';
    }

    public function description(): string
    {
        return 'Staff master with UDISE teacher block — qualification, TET, professional qualification, category.';
    }

    public function appliesTo(): string
    {
        return 'staff';
    }

    public function columns(): array
    {
        return [
            'Employee Code', 'Name', 'Gender', 'Date of Birth', 'Date of Joining',
            'Designation', 'Academic Qualification', 'Professional Qualification', 'TET',
            'Category', 'Nature of Appointment', 'Aadhaar', 'PAN',
        ];
    }

    public function rows(School $school): iterable
    {
        /** @var FieldLayerService $fields */
        $fields = app(FieldLayerService::class);

        $query = Staff::where('school_id', $school->id)->with('user')->orderBy('employee_code');

        foreach ($query->cursor()->chunk(500) as $chunk) {
            $eav = $fields->bulkCustomValues($school, 'staff', $chunk->pluck('id')->all());
            foreach ($chunk as $st) {
                yield [
                    $st->employee_code,
                    optional($st->user)->name,
                    ucfirst((string) $st->gender),
                    optional($st->date_of_birth)->format('Y-m-d'),
                    optional($st->date_of_joining)->format('Y-m-d'),
                    $st->designation,
                    $st->qualification,
                    $eav[$st->id]['professional_qualification'] ?? null,
                    $eav[$st->id]['tet_status'] ?? null,
                    $eav[$st->id]['staff_category'] ?? null,
                    $eav[$st->id]['nature_of_appointment'] ?? null,
                    $st->aadhaar_number,
                    $st->pan_number,
                ];
            }
        }
    }
}
