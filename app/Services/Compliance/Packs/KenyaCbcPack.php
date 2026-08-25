<?php

namespace App\Services\Compliance\Packs;

/**
 * Kenya — CBC / NEMIS. The ERP already ships CBC academics; this pack adds the
 * NEMIS government-reporting layer (UPI/assessment-number identity, NHIF/county
 * fields) and hides the India-specific core columns. Fields default to EAV
 * storage so no India-shaped columns are needed for a Kenyan school.
 */
class KenyaCbcPack extends BasePack
{
    public function key(): string
    {
        return 'ke_cbc';
    }

    public function label(): string
    {
        return 'Kenya — CBC / NEMIS';
    }

    public function description(): string
    {
        return 'NEMIS UPI / assessment number, county and CBC learner fields for Kenyan schools. Hides India-only columns.';
    }

    public function country(): ?string
    {
        return 'KE';
    }

    public function board(): ?string
    {
        return 'CBC';
    }

    public function icon(): string
    {
        return 'fas fa-flag';
    }

    /** Kenya schools should not see India-specific core columns. */
    public function coreFieldToggles(): array
    {
        return [
            'caste'          => false,
            'sub_caste'      => false,
            'is_bpl'         => false,
            'is_rte'         => false,
            'father_aadhaar' => false,
            'mother_aadhaar' => false,
        ];
    }

    public function fields(): array
    {
        $S = FieldDefinition::APPLIES_STUDENT;
        $T = FieldDefinition::APPLIES_STAFF;
        $H = FieldDefinition::APPLIES_SCHOOL;

        return [
            FieldDefinition::custom('nemis_upi', 'NEMIS UPI', $S, [
                'group' => 'NEMIS Identity',
                'help' => 'Unique Personal Identifier issued by NEMIS.',
            ]),
            FieldDefinition::custom('assessment_number', 'Assessment Number', $S, [
                'group' => 'NEMIS Identity',
            ]),
            FieldDefinition::custom('birth_cert_number', 'Birth Certificate No.', $S, [
                'group' => 'NEMIS Identity',
            ]),
            FieldDefinition::custom('county', 'County', $S, [
                'group' => 'NEMIS Identity',
            ]),
            FieldDefinition::custom('tsc_number', 'TSC Number', $T, [
                'group' => 'NEMIS Teacher',
                'help' => 'Teachers Service Commission number.',
            ]),
            FieldDefinition::custom('nemis_school_code', 'NEMIS School Code', $H, [
                'group' => 'NEMIS School',
            ]),
        ];
    }

    public function documentCategories(): array
    {
        return [
            'registration'   => ['label' => 'School Registration Certificate', 'owner' => 'school', 'expires' => false],
            'tsc_certificate'=> ['label' => 'TSC Certificate', 'owner' => 'staff', 'expires' => false],
        ];
    }

    public function reportKeys(): array
    {
        return ['nemis_learner', 'nemis_teacher'];
    }

    public function profileSections(): array
    {
        return ['identity', 'infrastructure'];
    }
}
