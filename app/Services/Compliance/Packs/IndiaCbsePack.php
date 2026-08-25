<?php

namespace App\Services\Compliance\Packs;

/**
 * India — CBSE / UDISE+ pack. The flagship pack. Declares the UDISE+/APAAR
 * student & teacher fields, the CBSE statutory document set, the validator rules
 * and the government reports. Storage bindings:
 *   - apaar_id / sr_number  → real students columns (hot: unique/indexed) [Phase 3 migration]
 *   - udise_code / infra    → school_compliance_profiles columns          [Phase 1 migration]
 *   - everything else       → custom_field_values EAV (no per-field migration)
 *
 * Declaring a column-backed field here is harmless before its migration lands;
 * FieldLayerService simply reads null until the column exists.
 */
class IndiaCbsePack extends BasePack
{
    public function key(): string
    {
        return 'in_cbse';
    }

    public function label(): string
    {
        return 'India — CBSE / UDISE+';
    }

    public function description(): string
    {
        return 'UDISE+, SARAS, OASIS, SQAAF, APAAR ID, Aadhaar, CWSN and CBSE statutory documents. The flagship pack for CBSE-affiliated schools.';
    }

    public function country(): ?string
    {
        return 'IN';
    }

    public function board(): ?string
    {
        return 'CBSE';
    }

    public function icon(): string
    {
        return 'fas fa-landmark';
    }

    public function coreFieldToggles(): array
    {
        // India schools see the India-specific core columns.
        return [
            'caste'          => true,
            'sub_caste'      => true,
            'is_bpl'         => true,
            'is_rte'         => true,
            'father_aadhaar' => true,
            'mother_aadhaar' => true,
        ];
    }

    public function fields(): array
    {
        $S = FieldDefinition::APPLIES_STUDENT;
        $T = FieldDefinition::APPLIES_STAFF;
        $H = FieldDefinition::APPLIES_SCHOOL;

        return [
            // ---- Student: UDISE+ / APAAR (hot fields → columns, Phase 3) ----
            FieldDefinition::column('apaar_id', 'APAAR ID', $S, [
                'group' => 'UDISE Identity', 'type' => 'text',
                'validation' => 'nullable|digits:12',
                'help' => '12-digit Automated Permanent Academic Account Registry ID.',
            ]),
            FieldDefinition::column('sr_number', 'SR Number', $S, [
                'group' => 'UDISE Identity',
                'help' => 'Scholar Register number (distinct from admission number).',
            ]),
            FieldDefinition::custom('cwsn_type', 'CWSN / Disability', $S, [
                'group' => 'UDISE Identity', 'type' => 'select',
                'options' => [
                    'none' => 'Not CWSN', 'visual' => 'Visual impairment',
                    'hearing' => 'Hearing impairment', 'loco_motor' => 'Loco-motor',
                    'intellectual' => 'Intellectual', 'learning' => 'Learning disability',
                    'autism' => 'Autism spectrum', 'multiple' => 'Multiple disabilities',
                    'other' => 'Other',
                ],
            ]),
            FieldDefinition::custom('minority_group', 'Minority Group', $S, [
                'group' => 'UDISE Identity', 'type' => 'select',
                'options' => [
                    'none' => 'None', 'muslim' => 'Muslim', 'christian' => 'Christian',
                    'sikh' => 'Sikh', 'buddhist' => 'Buddhist', 'jain' => 'Jain',
                    'parsi' => 'Parsi', 'other' => 'Other',
                ],
            ]),
            FieldDefinition::custom('income_group', 'Annual Income Group', $S, [
                'group' => 'UDISE Identity', 'type' => 'select',
                'options' => [
                    'below_50k' => 'Below ₹50,000', '50k_1l' => '₹50,000–1,00,000',
                    '1l_2l' => '₹1,00,000–2,00,000', '2l_5l' => '₹2,00,000–5,00,000',
                    'above_5l' => 'Above ₹5,00,000',
                ],
            ]),
            FieldDefinition::custom('scholarship_availed', 'Scholarship Availed', $S, [
                'group' => 'UDISE Identity', 'type' => 'boolean',
                'validation' => 'nullable|boolean',
            ]),

            // ---- Staff: UDISE+ teacher block ----
            FieldDefinition::custom('tet_status', 'TET Qualified', $T, [
                'group' => 'UDISE Teacher', 'type' => 'select',
                'options' => ['no' => 'Not qualified', 'ctet' => 'CTET', 'state_tet' => 'State TET', 'both' => 'Both'],
            ]),
            FieldDefinition::custom('professional_qualification', 'Professional Qualification', $T, [
                'group' => 'UDISE Teacher', 'type' => 'select',
                'options' => [
                    'none' => 'None', 'bed' => 'B.Ed', 'deled' => 'D.El.Ed', 'med' => 'M.Ed',
                    'bped' => 'B.P.Ed', 'ntt' => 'NTT', 'other' => 'Other',
                ],
            ]),
            FieldDefinition::custom('staff_category', 'Category', $T, [
                'group' => 'UDISE Teacher', 'type' => 'select',
                'options' => ['general' => 'General', 'obc' => 'OBC', 'sc' => 'SC', 'st' => 'ST'],
            ]),
            FieldDefinition::custom('staff_disability', 'Disability', $T, [
                'group' => 'UDISE Teacher', 'type' => 'text',
            ]),
            FieldDefinition::custom('nature_of_appointment', 'Nature of Appointment', $T, [
                'group' => 'UDISE Teacher', 'type' => 'select',
                'options' => ['regular' => 'Regular', 'contract' => 'Contract', 'guest' => 'Guest', 'part_time' => 'Part-time'],
            ]),

            // ---- School profile: UDISE / SARAS (columns → school_compliance_profiles, Phase 1) ----
            FieldDefinition::column('udise_code', 'UDISE+ Code', $H, [
                'group' => 'UDISE School', 'column' => 'udise_code',
                'validation' => 'nullable|digits:11',
                'help' => '11-digit UDISE+ school code.',
            ]),
            FieldDefinition::column('affiliation_no', 'CBSE Affiliation No.', $H, [
                'group' => 'CBSE Affiliation', 'column' => 'affiliation_no',
            ]),
        ];
    }

    public function documentCategories(): array
    {
        return [
            // school-level statutory documents that expire and drive renewal alerts
            'affiliation_letter' => ['label' => 'CBSE Affiliation Letter', 'owner' => 'school', 'expires' => true],
            'recognition'        => ['label' => 'Recognition Certificate', 'owner' => 'school', 'expires' => true],
            'fire_noc'           => ['label' => 'Fire Safety NOC', 'owner' => 'school', 'expires' => true],
            'building_safety'    => ['label' => 'Building Safety Certificate', 'owner' => 'school', 'expires' => true],
            'sanitation'         => ['label' => 'Sanitation Certificate', 'owner' => 'school', 'expires' => true],
            'water_test'         => ['label' => 'Water Testing Report', 'owner' => 'school', 'expires' => true],
            'transport_fitness'  => ['label' => 'Transport Fitness', 'owner' => 'school', 'expires' => true],
            'pollution'          => ['label' => 'Pollution Certificate', 'owner' => 'school', 'expires' => true],
            'insurance'          => ['label' => 'Insurance', 'owner' => 'school', 'expires' => true],
            'society_reg'        => ['label' => 'Society Registration', 'owner' => 'school', 'expires' => false],
            'trust_deed'         => ['label' => 'Trust Deed', 'owner' => 'school', 'expires' => false],
            'pan'                => ['label' => 'PAN', 'owner' => 'school', 'expires' => false],
            'gst'                => ['label' => 'GST Registration', 'owner' => 'school', 'expires' => false],
            // staff statutory documents
            'police_verification'=> ['label' => 'Police Verification', 'owner' => 'staff', 'expires' => true],
            'tet_certificate'    => ['label' => 'TET Certificate', 'owner' => 'staff', 'expires' => false],
        ];
    }

    public function validatorKeys(): array
    {
        return ['missing_apaar', 'aadhaar_verhoeff', 'dob_age_mismatch', 'duplicate_pen', 'invalid_ifsc', 'missing_category'];
    }

    public function reportKeys(): array
    {
        return ['udise_student', 'udise_teacher', 'udise_school'];
    }

    public function checklistKeys(): array
    {
        return ['cbse_affiliation_renewal', 'annual_inspection'];
    }

    public function profileSections(): array
    {
        return ['identity', 'society', 'affiliation', 'infrastructure', 'sqaaf'];
    }
}
