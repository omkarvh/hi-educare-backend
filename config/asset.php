<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Asset Tag (Barcode / QR payload)
    |--------------------------------------------------------------------------
    | Tags are auto-generated when an asset is registered without a manual tag.
    | Format: {prefix}-{zero-padded id}, e.g. AST-00001. The prefix is global
    | here but can be overridden per school later without a schema change.
    */
    'tag_prefix'  => 'AST',
    'tag_padding' => 5,

    /*
    |--------------------------------------------------------------------------
    | Lifecycle statuses
    |--------------------------------------------------------------------------
    | Drives badges, dashboards, and the state machine. Keep keys stable — they
    | are persisted on the assets table.
    */
    'statuses' => [
        'in_store'          => 'In Store',
        'in_use'            => 'In Use',
        'under_maintenance' => 'Under Maintenance',
        'retired'           => 'Retired',
        'disposed'          => 'Disposed',
        'lost'              => 'Lost',
    ],

    /*
    |--------------------------------------------------------------------------
    | Physical condition grades
    |--------------------------------------------------------------------------
    */
    'conditions' => [
        'new'     => 'New',
        'good'    => 'Good',
        'fair'    => 'Fair',
        'poor'    => 'Poor',
        'damaged' => 'Damaged',
    ],

    /*
    |--------------------------------------------------------------------------
    | Depreciation methods (computed by DepreciationService in Phase 3)
    |--------------------------------------------------------------------------
    */
    'depreciation_methods' => [
        'none'              => 'No Depreciation',
        'straight_line'     => 'Straight Line',
        'declining_balance' => 'Declining Balance',
        'wdv'               => 'Written Down Value (WDV)',
    ],
    'default_depreciation_method' => 'straight_line',

    /*
    |--------------------------------------------------------------------------
    | Funding sources (audit-relevant for government/grant-funded assets)
    |--------------------------------------------------------------------------
    */
    'funding_sources' => [
        'school_fund' => 'School Fund',
        'govt_grant'  => 'Government Grant',
        'donation'    => 'Donation',
        'csr'         => 'CSR / Sponsorship',
        'other'       => 'Other',
    ],

    /*
    |--------------------------------------------------------------------------
    | Assignable targets (custody)
    |--------------------------------------------------------------------------
    | Assets are allocated polymorphically. The schema also supports students
    | (added later behind a search picker); these are the types exposed in the
    | Phase 2 allocation UI. Keys are stable and stored as the morph alias.
    */
    'assignable_types' => [
        'staff'      => ['label' => 'Staff',       'model' => \App\Models\Staff::class],
        'department' => ['label' => 'Department',   'model' => \App\Models\Department::class],
        'class'      => ['label' => 'Class / Room', 'model' => \App\Models\SchoolClass::class],
    ],

    /*
    |--------------------------------------------------------------------------
    | Dashboard windows
    |--------------------------------------------------------------------------
    | Days ahead used by the "Warranty expiring soon" widget and the default
    | maintenance reminder lead time.
    */
    'warranty_window_days'      => 30,
    'maintenance_reminder_days' => 7,

    /*
    |--------------------------------------------------------------------------
    | Depreciation periods
    |--------------------------------------------------------------------------
    | Depreciation is posted monthly. The financial-year label is derived from
    | this start month (4 = April–March, common for Indian schools; set 1 for a
    | calendar financial year).
    */
    'financial_year_start_month' => 4,
];
