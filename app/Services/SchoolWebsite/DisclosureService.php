<?php

declare(strict_types=1);

namespace App\Services\SchoolWebsite;

use App\Models\School;
use App\Models\SchoolWebsite\Disclosure;
use App\Models\Staff;
use App\Models\Student;
use Illuminate\Support\Collection;

/**
 * CBSE Mandatory Public Disclosure — the canonical A–H field schema plus
 * ERP-driven pre-fill. Kept dynamic (schema in code, values in the
 * school_website_disclosures table) so CBSE format changes are cheap.
 */
class DisclosureService
{
    /**
     * The CBSE disclosure schema: category => [label, fields => [key => label]].
     *
     * @return array<string, array{label: string, value_type?: string, fields: array<string, string>}>
     */
    public function schema(): array
    {
        return [
            'A' => ['label' => 'General Information', 'fields' => [
                'school_name' => 'Name of the School',
                'affiliation_no' => 'Affiliation No.',
                'school_code' => 'School Code',
                'address' => 'Complete Address',
                'principal_name' => 'Principal Name',
                'school_email' => 'Email',
                'school_phone' => 'Contact No.',
                'year_established' => 'Year of Establishment',
            ]],
            'B' => ['label' => 'Documents & Information', 'value_type' => 'document', 'fields' => [
                'affiliation_letter' => 'Copy of Affiliation/Upgradation Letter',
                'society_registration' => 'Society/Trust Registration Certificate',
                'noc' => 'No Objection Certificate (NOC)',
                'recognition_certificate' => 'Recognition Certificate under RTE Act',
                'building_safety' => 'Building Safety Certificate',
                'fire_safety' => 'Fire Safety Certificate',
                'deo_certificate' => 'Self-Certification / DEO Certificate',
                'water_health_sanitation' => 'Water, Health & Sanitation Certificates',
            ]],
            'C' => ['label' => 'Result & Academics', 'fields' => [
                'fee_structure' => 'Fee Structure of the School',
                'annual_calendar' => 'Annual Academic Calendar',
                'smc' => 'List of School Management Committee (SMC)',
                'pta' => 'List of Parents Teachers Association (PTA) Members',
                'result_class_x' => 'Last 3-year Board Result (Class X)',
                'result_class_xii' => 'Last 3-year Board Result (Class XII)',
            ]],
            'D' => ['label' => 'Staff (Teaching)', 'fields' => [
                'principal_qualification' => 'Principal Qualification',
                'total_teachers' => 'Total No. of Teachers',
                'pgt' => 'PGT Count',
                'tgt' => 'TGT Count',
                'prt' => 'PRT Count',
                'teacher_student_ratio' => 'Teacher-Student Ratio',
            ]],
            'E' => ['label' => 'School Infrastructure', 'fields' => [
                'total_campus_area' => 'Total Campus Area (sq. mtr)',
                'built_up_area' => 'Built-up Area (sq. mtr)',
                'playground_area' => 'Area of Playground (sq. mtr)',
                'no_of_classrooms' => 'No. of Classrooms',
                'library_books' => 'No. of Books in Library',
                'labs' => 'Details of Laboratories',
            ]],
        ];
    }

    /**
     * Existing saved values keyed by field_key.
     *
     * @return Collection<string, Disclosure>
     */
    public function saved(School $school): Collection
    {
        return Disclosure::withoutGlobalScopes()
            ->where('school_id', $school->id)
            ->get()
            ->keyBy('field_key');
    }

    /**
     * Sensible pre-fill from ERP data for text fields the school hasn't set yet.
     *
     * @return array<string, string>
     */
    public function prefill(School $school): array
    {
        return array_filter([
            'school_name' => (string) ($school->name ?? ''),
            'affiliation_no' => (string) ($school->affiliation_number ?? ''),
            'school_code' => (string) ($school->school_code ?? ''),
            'address' => (string) ($school->address ?? ''),
            'principal_name' => (string) ($school->principal_name ?? ''),
            'school_email' => (string) ($school->email ?? ''),
            'school_phone' => (string) ($school->phone ?? ''),
            'total_teachers' => (string) Staff::withoutGlobalScopes()->where('school_id', $school->id)->count(),
            'teacher_student_ratio' => $this->ratio($school),
        ]);
    }

    /** Category key for school-added rows beyond the CBSE baseline. */
    public const EXTRA_CATEGORY = 'F';

    /** @return array<string, string> every category key => label (schema + extra) */
    public function categories(): array
    {
        $out = [];
        foreach ($this->schema() as $key => $group) {
            $out[$key] = $group['label'];
        }
        $out[self::EXTRA_CATEGORY] = 'Additional Information';

        return $out;
    }

    /**
     * School-added rows (field_keys outside the baseline schema), grouped by category.
     *
     * @return array<string, Collection<int, Disclosure>>
     */
    public function customRows(School $school): array
    {
        $schemaKeys = [];
        foreach ($this->schema() as $group) {
            $schemaKeys = array_merge($schemaKeys, array_keys($group['fields']));
        }

        return Disclosure::withoutGlobalScopes()
            ->where('school_id', $school->id)
            ->whereNotIn('field_key', $schemaKeys)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get()
            ->groupBy('category')
            ->all();
    }

    /**
     * Fully-merged sections for the PUBLIC page: baseline schema rows (saved
     * value, else ERP prefill) followed by the school's custom rows; the extra
     * category appears only when it has rows. Never shows "—" for facts the
     * ERP already knows.
     *
     * @return array<string, array{label: string, rows: array<int, array{label: string, value: ?string, is_document: bool}>}>
     */
    public function publicSections(School $school): array
    {
        $saved = $this->saved($school);
        $prefill = $this->prefill($school);
        $custom = $this->customRows($school);

        $sections = [];
        foreach ($this->schema() as $category => $group) {
            $rows = [];
            foreach ($group['fields'] as $fieldKey => $label) {
                $row = $saved[$fieldKey] ?? null;
                $isDoc = $row ? ($row->value_type === 'document') : (($group['value_type'] ?? 'text') === 'document');
                $value = $row->value ?? null;
                if (!$isDoc && ($value === null || $value === '')) {
                    $value = $prefill[$fieldKey] ?? null;
                }
                $rows[] = ['label' => $label, 'value' => $value, 'is_document' => $isDoc && (bool) $value];
            }
            foreach ($custom[$category] ?? [] as $extra) {
                $rows[] = ['label' => $extra->field_label, 'value' => $extra->value, 'is_document' => $extra->value_type === 'document' && (bool) $extra->value];
            }
            $sections[$category] = ['label' => $group['label'], 'rows' => $rows];
        }

        if (!empty($custom[self::EXTRA_CATEGORY])) {
            $rows = [];
            foreach ($custom[self::EXTRA_CATEGORY] as $extra) {
                $rows[] = ['label' => $extra->field_label, 'value' => $extra->value, 'is_document' => $extra->value_type === 'document' && (bool) $extra->value];
            }
            $sections[self::EXTRA_CATEGORY] = ['label' => 'Additional Information', 'rows' => $rows];
        }

        return $sections;
    }

    private function ratio(School $school): string
    {
        $staff = Staff::withoutGlobalScopes()->where('school_id', $school->id)->count();
        $students = Student::withoutGlobalScopes()->where('school_id', $school->id)->count();

        return ($staff > 0 && $students > 0) ? '1:' . (int) round($students / $staff) : '';
    }
}
