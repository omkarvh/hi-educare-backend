<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Module Registry
    |--------------------------------------------------------------------------
    |
    | is_core: If true, the module cannot be disabled. It is essential for
    | the system to function (e.g., student management, academics).
    |
    */

    'student_info' => [
        'name' => 'Student Information',
        'is_core' => true,
        'icon' => 'fas fa-user-graduate',
    ],
    'academics' => [
        'name' => 'Academics',
        'is_core' => true,
        'icon' => 'fas fa-book',
    ],
    'fees' => [
        'name' => 'Fees Collection',
        'is_core' => true,
        'icon' => 'fas fa-money-bill-wave',
    ],
    'hr' => [
        'name' => 'Human Resource',
        'is_core' => true,
        'icon' => 'fas fa-users-cog',
    ],
    'exams' => [
        'name' => 'Offline Examinations',
        'is_core' => true,
        'icon' => 'fas fa-graduation-cap',
    ],
    'certificates' => [
        'name' => 'Certificates & Documents',
        'is_core' => true,
        'icon' => 'fas fa-certificate',
    ],    
    'homework' => [
        'name' => 'Homework',
        'is_core' => false,
        'icon' => 'fas fa-edit',
    ],
    'library' => [
        'name' => 'Library Management',
        'is_core' => false,
        'icon' => 'fas fa-book-open',
    ],
    'transport' => [
        'name' => 'Transport',
        'is_core' => false,
        'icon' => 'fas fa-bus',
    ],
    'hostel' => [
        'name' => 'Hostel',
        'is_core' => false,
        'icon' => 'fas fa-hotel',
    ],
    'inventory' => [
        'name' => 'Inventory',
        'is_core' => false,
        'icon' => 'fas fa-boxes',
    ],
    'asset_management' => [
        'name' => 'Asset Management',
        'is_core' => false,
        'icon' => 'fas fa-cubes',
    ],
    'ai_assistant' => [
        'name' => 'AI Assistant & Analytics',
        'is_core' => false,
        'icon' => 'fas fa-robot',
    ],
    'knowledge_base' => [
        'name' => 'Knowledge Base & Chatbot',
        'is_core' => false,
        'icon' => 'fas fa-comments',
    ],
    'study_center' => [
        'name' => 'Study Center',
        'is_core' => false,
        'icon' => 'fas fa-laptop-code',
    ],
    'live_class' => [
        'name' => 'Live Classes',
        'is_core' => false,
        'icon' => 'fas fa-video',
    ],
    'accounts' => [
        'name' => 'Accounts & Finance',
        'is_core' => false,
        'icon' => 'fas fa-file-invoice-dollar',
    ],
    'front_office' => [
        'name' => 'Front Office',
        'is_core' => false,
        'icon' => 'fas fa-building',
    ],
    'lead_management' => [
        'name' => 'Lead Management',
        'is_core' => false,
        'icon' => 'fas fa-funnel-dollar',
    ],
    'communication' => [
        'name' => 'Communications',
        'is_core' => false,
        'icon' => 'fas fa-bullhorn',
    ],
    'online_exam' => [
        'name' => 'Online Examinations',
        'is_core' => false,
        'icon' => 'fas fa-network-wired',
    ],
    'biometric' => [
        'name' => 'Biometric Attendance',
        'is_core' => false,
        'icon' => 'fas fa-fingerprint',
    ],
    'cbc' => [
        'name' => 'CBC / Competency Academics',
        'is_core' => false,
        'icon' => 'fas fa-cubes',
    ],
    'health_records' => [
        'name' => 'Student Health Records',
        'is_core' => false,
        'icon' => 'fas fa-heartbeat',
    ],
    'apps_center' => [
        'name' => 'Apps Center',
        'is_core' => false,
        'icon' => 'fas fa-th',
    ],
    'ptm' => [
        'name' => 'Parent–Teacher Meetings',
        'is_core' => false,
        'icon' => 'fas fa-handshake',
    ],
    'lesson_plan' => [
        'name' => 'Lesson Planner',
        'is_core' => false,
        'icon' => 'fas fa-clipboard-list',
    ],
    'digital_evaluation' => [
        'name' => 'Digital Evaluation (OSM)',
        'is_core' => false,
        'icon' => 'fas fa-pen-nib',
    ],
    'qr_attendance' => [
        'name' => 'QR Code Attendance',
        'is_core' => false,
        'icon' => 'fas fa-qrcode',
    ],
    'assessment' => [
        'name' => 'Assessment',
        'is_core' => false,
        'icon' => 'fas fa-clipboard-check',
    ],
];
