<?php

/*
|--------------------------------------------------------------------------
| Permissions UI metadata
|--------------------------------------------------------------------------
|
| Presentation-only map used by the Roles & Permissions screens. It does NOT
| affect what a permission does — it only controls the icon and the friendly
| label shown for each module (the first segment of a permission name, e.g.
| "student" in "student.profile.edit"). Modules not listed fall back to the
| default icon and a title-cased version of the module key.
|
*/

return [

    'default_icon' => 'fas fa-folder',

    // module key => FontAwesome 5 icon class (AdminLTE bundles FA5 free)
    'icons' => [
        'academics'     => 'fas fa-graduation-cap',
        'student'       => 'fas fa-user-graduate',
        'fees'          => 'fas fa-money-bill-wave',
        'exams'         => 'fas fa-file-alt',
        'exam'          => 'fas fa-clipboard-list',
        'certificates'  => 'fas fa-certificate',
        'communicate'   => 'fas fa-bullhorn',
        'hr'            => 'fas fa-users-cog',
        'subscription'  => 'fas fa-sync-alt',
        'settings'      => 'fas fa-cog',
        'frontoffice'   => 'fas fa-concierge-bell',
        'accounts'      => 'fas fa-wallet',
        'library'       => 'fas fa-book',
        'hostel'        => 'fas fa-bed',
        'transport'     => 'fas fa-bus',
        'inventory'     => 'fas fa-boxes',
        'reports'       => 'fas fa-chart-bar',
        'system'        => 'fas fa-server',
        'cbc'           => 'fas fa-layer-group',
        'gallery'       => 'fas fa-images',
        'accounting'    => 'fas fa-balance-scale',
        'ptm'           => 'fas fa-handshake',
        'lesson_plan'   => 'fas fa-chalkboard-teacher',
        'osm'           => 'fas fa-highlighter',
        'asset'         => 'fas fa-building',
        'qr_attendance' => 'fas fa-qrcode',
        'study'         => 'fas fa-laptop',
    ],

    // module key => label override (acronyms / multi-word names that don't
    // title-case nicely). Anything missing is auto title-cased.
    'labels' => [
        'hr'            => 'Human Resource',
        'cbc'           => 'CBC',
        'ptm'           => 'PTM',
        'osm'           => 'OSM',
        'qr_attendance' => 'QR Attendance',
        'frontoffice'   => 'Front Office',
        'lesson_plan'   => 'Lesson Planner',
        'study'         => 'Study Center',
        'exam'          => 'Offline Exam',
        'exams'         => 'Examinations',
    ],

];
