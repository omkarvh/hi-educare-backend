<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Compliance reference lists
    |--------------------------------------------------------------------------
    |
    | Option lists for the School Compliance Profile editor (Phase 1). Kept in
    | config (not code) so a deployment can tune the wording/choices without a
    | migration. Pack-specific field OPTIONS still live in the pack classes;
    | these are the shared, profile-level structured lists.
    |
    */

    'management_types' => [
        'government'         => 'Government',
        'govt_aided'         => 'Government Aided',
        'private_unaided'    => 'Private Unaided',
        'central_govt'       => 'Central Government',
        'local_body'         => 'Local Body',
        'other'              => 'Other',
    ],

    'school_categories' => [
        'primary'            => 'Primary (I–V)',
        'upper_primary'      => 'Upper Primary (I–VIII)',
        'secondary'          => 'Secondary (I–X)',
        'higher_secondary'   => 'Higher Secondary (I–XII)',
        'pre_primary'        => 'Pre-Primary + above',
        'other'              => 'Other',
    ],

    'boards' => [
        'cbse'   => 'CBSE',
        'cisce'  => 'CISCE (ICSE/ISC)',
        'state'  => 'State Board',
        'ib'     => 'IB',
        'igcse'  => 'Cambridge / IGCSE',
        'nios'   => 'NIOS',
        'cbc'    => 'CBC (Kenya)',
        'other'  => 'Other',
    ],

    'mediums' => [
        'english'  => 'English',
        'hindi'    => 'Hindi',
        'regional' => 'Regional',
        'other'    => 'Other',
    ],

    'affiliation_categories' => [
        'provisional' => 'Provisional',
        'regular'     => 'Regular',
        'permanent'   => 'Permanent',
    ],

    /*
    | Infrastructure block (UDISE+). 'bool' items render as switches, 'int' as
    | number inputs, 'text' as text inputs. Grouped for the editor layout.
    */
    'infrastructure' => [
        'Basics' => [
            'building_status'   => ['label' => 'Building Ownership', 'type' => 'select', 'options' => ['owned' => 'Owned', 'rented' => 'Rented', 'rent_free' => 'Rent-free', 'other' => 'Other']],
            'total_classrooms'  => ['label' => 'Total Classrooms', 'type' => 'int'],
            'land_area'         => ['label' => 'Land Area', 'type' => 'text'],
            'boundary_wall'     => ['label' => 'Boundary Wall', 'type' => 'bool'],
        ],
        'Utilities' => [
            'electricity'    => ['label' => 'Electricity', 'type' => 'bool'],
            'internet'       => ['label' => 'Internet', 'type' => 'bool'],
            'drinking_water' => ['label' => 'Drinking Water', 'type' => 'bool'],
            'cctv'           => ['label' => 'CCTV', 'type' => 'bool'],
            'ramps'          => ['label' => 'Ramps (CWSN access)', 'type' => 'bool'],
        ],
        'Toilets' => [
            'toilets_boys'  => ['label' => 'Boys Toilets', 'type' => 'int'],
            'toilets_girls' => ['label' => 'Girls Toilets', 'type' => 'int'],
            'toilets_cwsn'  => ['label' => 'CWSN Toilets', 'type' => 'int'],
        ],
        'Academic Facilities' => [
            'library'          => ['label' => 'Library', 'type' => 'bool'],
            'library_books'    => ['label' => 'Library Books', 'type' => 'int'],
            'lab_physics'      => ['label' => 'Physics Lab', 'type' => 'bool'],
            'lab_chemistry'    => ['label' => 'Chemistry Lab', 'type' => 'bool'],
            'lab_biology'      => ['label' => 'Biology Lab', 'type' => 'bool'],
            'lab_computer'     => ['label' => 'Computer Lab', 'type' => 'bool'],
            'lab_composite'    => ['label' => 'Composite Lab', 'type' => 'bool'],
            'smart_classrooms' => ['label' => 'Smart Classrooms', 'type' => 'int'],
            'playground'       => ['label' => 'Playground', 'type' => 'bool'],
        ],
    ],

    /*
    | CBSE SQAAF self-assessment domains. Scored 1–4 (or left blank). Used to
    | drive the CBSE readiness score in Phase 5.
    */
    'sqaaf_domains' => [
        'scholastic'              => 'Scholastic Processes',
        'co_scholastic'           => 'Co-Scholastic Processes',
        'infrastructure'          => 'Infrastructure & Resources',
        'human_resource'          => 'Human Resources',
        'management_governance'   => 'Management & Governance',
        'leadership'              => 'Leadership',
        'beneficiary_satisfaction'=> 'Beneficiary Satisfaction',
    ],

    'sqaaf_scale' => [
        1 => '1 — Beginning',
        2 => '2 — Progressing',
        3 => '3 — Proficient',
        4 => '4 — Excellent',
    ],

    /*
    |--------------------------------------------------------------------------
    | Readiness scoring (Phase 5)
    |--------------------------------------------------------------------------
    | Component weights per headline score. Unavailable components (e.g. no
    | validation run yet) are dropped and the remaining weights renormalised.
    */
    'score_weights' => [
        'udise'  => ['profile' => 0.30, 'documents' => 0.30, 'data' => 0.40],
        'cbse'   => ['affiliation' => 0.40, 'sqaaf' => 0.30, 'documents' => 0.30],
        'health' => ['infrastructure' => 0.60, 'documents' => 0.40],
    ],

    // Profile fields that count toward "profile completeness".
    'profile_key_fields' => [
        'udise_code', 'board', 'management_type', 'school_category',
        'established_year', 'recognition_no',
    ],

    /*
    | Inspection checklist templates. Enabled per school via a pack's
    | checklistKeys(). key => ['label' => ..., 'sections' => [ section => [ itemKey => label ] ]]
    */
    'inspection_checklists' => [
        'annual_inspection' => [
            'label' => 'Annual Inspection',
            'sections' => [
                'Safety' => [
                    'fire_drill'        => 'Fire drill conducted this year',
                    'fire_equipment'    => 'Fire extinguishers serviced & in date',
                    'first_aid'         => 'First-aid kits stocked in every block',
                    'evacuation_plan'   => 'Evacuation plan displayed',
                    'cctv_working'      => 'CCTV operational and recording',
                ],
                'Facilities' => [
                    'drinking_water'    => 'Safe drinking water available',
                    'toilets_functional'=> 'Separate functional toilets (boys/girls/CWSN)',
                    'ramps'             => 'Ramps / accessibility for CWSN',
                    'library_stocked'   => 'Library functional and stocked',
                    'labs_equipped'     => 'Labs equipped and safe',
                ],
                'Records' => [
                    'admission_register'=> 'Admission & withdrawal register up to date',
                    'staff_records'     => 'Staff service records complete',
                    'fee_records'       => 'Fee registers & receipts maintained',
                    'attendance'        => 'Student & staff attendance maintained',
                ],
            ],
        ],
        'cbse_affiliation_renewal' => [
            'label' => 'CBSE Affiliation Renewal',
            'sections' => [
                'Statutory Documents' => [
                    'building_safety'   => 'Building safety certificate valid',
                    'fire_noc'          => 'Fire NOC valid',
                    'sanitation'        => 'Sanitation certificate valid',
                    'water_test'        => 'Water testing report valid',
                    'land_documents'    => 'Land documents in order',
                ],
                'Governance' => [
                    'society_registered'=> 'Society/Trust registration valid',
                    'smc_constituted'   => 'School Management Committee constituted',
                    'staff_qualified'   => 'Teaching staff meet CBSE qualification norms',
                    'salary_norms'      => 'Salary paid through bank as per norms',
                ],
                'Academics' => [
                    'oasis_updated'     => 'OASIS data updated',
                    'sqaaf_submitted'   => 'SQAAF self-assessment completed',
                ],
            ],
        ],
    ],

    /*
    | Recurring statutory dates for the compliance calendar (indicative — verify
    | against the official circular for the year). month/day are recurring.
    */
    'statutory_dates' => [
        ['label' => 'UDISE+ data collection freeze (indicative)', 'month' => 9, 'day' => 30],
        ['label' => 'SARAS / OASIS annual update window (indicative)', 'month' => 7, 'day' => 31],
    ],
];
