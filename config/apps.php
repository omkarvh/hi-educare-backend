<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Apps Center — Tool Categories
    |--------------------------------------------------------------------------
    |
    | Each tool in the Apps Center belongs to one of these categories.
    | The gallery page uses these to render filter tabs.
    |
    */

    'categories' => [
        'academic'  => ['name' => 'Academic',  'icon' => 'fas fa-graduation-cap', 'color' => '#007bff'],
        'insights'  => ['name' => 'Insights',  'icon' => 'fas fa-chart-line',     'color' => '#28a745'],
        'utility'   => ['name' => 'Utility',   'icon' => 'fas fa-tools',          'color' => '#ffc107'],
        'analytics' => ['name' => 'Analytics', 'icon' => 'fas fa-chart-bar',      'color' => '#17a2b8'],
    ],

    /*
    |--------------------------------------------------------------------------
    | Role Mapping for display in the gallery
    |--------------------------------------------------------------------------
    */

    'role_labels' => [
        'super_admin'  => 'Super Admin',
        'school_admin' => 'School Admin',
        'principal'    => 'Principal',
        'teacher'      => 'Teacher',
        'staff'        => 'Staff',
    ],
];
