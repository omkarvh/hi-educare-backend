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
    | suite: Which ERP Navigator suite the module belongs to (see the `suites`
    | block in config/erp_map.php). This replaces the string-matching guess the
    | Command Center dashboard used to make on section names. Missing/unknown
    | values fall back to the `admin` suite — never to a crash.
    |
    | description: One line, plain language, written for a school admin who has
    | never seen the module. Surfaced on the ERP Navigator module cards and in
    | search results. A missing description degrades to just the module name;
    | `php artisan erp:map-doctor` reports the gap rather than failing a release.
    |
    */

    'student_info' => [
        'name' => 'Student Information',
        'is_core' => true,
        'icon' => 'fas fa-user-graduate',
        'suite' => 'students',
        'description' => 'The student record everything else hangs off — admission, profile, guardians, documents, categories and houses.',
    ],
    'academics' => [
        'name' => 'Academics',
        'is_core' => true,
        'icon' => 'fas fa-book',
        'suite' => 'academics',
        'description' => 'Classes, sections, subjects, the academic session and the timetable that drives attendance and exams.',
    ],
    'fees' => [
        'name' => 'Fees Collection',
        'is_core' => true,
        'icon' => 'fas fa-money-bill-wave',
        'suite' => 'finance',
        'description' => 'Fee structures, assignment, collection, discounts, dues, challans and receipts.',
    ],
    'hr' => [
        'name' => 'Human Resource',
        'is_core' => true,
        'icon' => 'fas fa-users-cog',
        'suite' => 'staff',
        'description' => 'Staff records, attendance, leave, payroll, appraisals and employment events.',
    ],
    'exams' => [
        'name' => 'Offline Examinations',
        'is_core' => true,
        'icon' => 'fas fa-graduation-cap',
        'suite' => 'academics',
        'description' => 'Exam setup, datesheets, admit cards, marks entry, grading and printed report cards.',
    ],
    'certificates' => [
        'name' => 'Certificates & Documents',
        'is_core' => true,
        'icon' => 'fas fa-certificate',
        'suite' => 'students',
        'description' => 'Designed, printable school documents — transfer and bonafide certificates, letters and awards.',
    ],
    'id_cards' => [
        // Core deliberately: the ID Cards menu is the front door to printing
        // that every school already pays for. Plan-gating it would make the
        // module vanish for anyone whose plan predates it.
        'name' => 'ID Cards',
        'is_core' => true,
        'icon' => 'fas fa-id-card',
        'suite' => 'students',
        'description' => 'Design and batch-print student and staff ID cards from the visual card designer.',
    ],

    'website' => [
        // Deliberately NOT core: the public school website is a standalone
        // product (section builder, templates, CBSE disclosure, enquiry forms)
        // and is sold as an add-on. Every plan that existed when the module was
        // promoted is backfilled by the accompanying migration, so no school
        // loses a live site — only NEW plans can be created without it.
        'name' => 'School Website',
        'is_core' => false,
        'icon' => 'fas fa-globe',
        'suite' => 'admin',
        'description' => 'The school\'s public website — pages, notices, galleries, disclosure and online enquiry forms.',
    ],

    'homework' => [
        'name' => 'Homework',
        'is_core' => false,
        'icon' => 'fas fa-edit',
        'suite' => 'academics',
        'description' => 'Set homework, collect submissions and review them from the staff app or the panel.',
    ],
    'library' => [
        'name' => 'Library Management',
        'is_core' => false,
        'icon' => 'fas fa-book-open',
        'suite' => 'operations',
        'description' => 'Book catalogue, member cards, issue and return, and overdue fines.',
    ],
    'transport' => [
        'name' => 'Transport',
        'is_core' => false,
        'icon' => 'fas fa-bus',
        'suite' => 'operations',
        'description' => 'Routes, stops, vehicles, drivers, transport fees and live bus tracking.',
    ],
    'hostel' => [
        'name' => 'Hostel',
        'is_core' => false,
        'icon' => 'fas fa-hotel',
        'suite' => 'operations',
        'description' => 'Hostels, rooms, bed allocation and boarder records.',
    ],
    'inventory' => [
        'name' => 'Inventory',
        'is_core' => false,
        'icon' => 'fas fa-boxes',
        'suite' => 'operations',
        'description' => 'Stock items, suppliers, purchases, issues and the school store.',
    ],
    'asset_management' => [
        'name' => 'Asset Management',
        'is_core' => false,
        'icon' => 'fas fa-cubes',
        'suite' => 'operations',
        'description' => 'Fixed-asset register with assignment, maintenance, audit, depreciation and disposal.',
    ],
    'ai_assistant' => [
        'name' => 'AI Assistant & Analytics',
        'is_core' => false,
        'icon' => 'fas fa-robot',
        'suite' => 'admin',
        'description' => 'Ask questions about your school in plain language and get answers from live data.',
    ],
    'knowledge_base' => [
        'name' => 'Knowledge Base & Chatbot',
        'is_core' => false,
        'icon' => 'fas fa-comments',
        'suite' => 'engagement',
        'description' => 'A searchable help library for staff and parents, with a chatbot front end.',
    ],
    'study_center' => [
        'name' => 'Study Center',
        'is_core' => false,
        'icon' => 'fas fa-laptop-code',
        'suite' => 'academics',
        'description' => 'Share study material, notes and video lessons with students by class.',
    ],
    'live_class' => [
        'name' => 'Live Classes',
        'is_core' => false,
        'icon' => 'fas fa-video',
        'suite' => 'academics',
        'description' => 'Schedule and run online classes, with join links pushed to the parent and staff apps.',
    ],
    'accounts' => [
        'name' => 'Accounts & Finance',
        'is_core' => false,
        'icon' => 'fas fa-file-invoice-dollar',
        'suite' => 'finance',
        'description' => 'Double-entry bookkeeping — chart of accounts, journals, day book, reconciliation and Tally export.',
    ],
    'front_office' => [
        'name' => 'Front Office',
        'is_core' => false,
        'icon' => 'fas fa-building',
        'suite' => 'operations',
        'description' => 'The reception desk — admission enquiries, visitors, gate passes, calls, postal records and complaints.',
    ],
    'lead_management' => [
        'name' => 'Lead Management',
        'is_core' => false,
        'icon' => 'fas fa-funnel-dollar',
        'suite' => 'students',
        'description' => 'Track admission enquiries as leads through follow-ups until they convert to an admission.',
    ],
    'communication' => [
        'name' => 'Communications',
        'is_core' => false,
        'icon' => 'fas fa-bullhorn',
        'suite' => 'engagement',
        'description' => 'Notices, SMS, WhatsApp, email and push — sent to parents, students or staff.',
    ],
    'online_exam' => [
        'name' => 'Online Examinations',
        'is_core' => false,
        'icon' => 'fas fa-network-wired',
        'suite' => 'academics',
        'description' => 'Question banks and timed online tests students sit in the browser or the app.',
    ],
    'biometric' => [
        'name' => 'Biometric Attendance',
        'is_core' => false,
        'icon' => 'fas fa-fingerprint',
        'suite' => 'operations',
        'description' => 'ZKTeco / eSSL device fleet pushing punches straight into staff and student attendance.',
    ],
    'cbc' => [
        'name' => 'CBC / Competency Academics',
        'is_core' => false,
        'icon' => 'fas fa-cubes',
        'suite' => 'academics',
        'description' => 'Competency-based curriculum — learning areas, strands, pathways and competency reports.',
    ],
    'health_records' => [
        'name' => 'Student Health Records',
        'is_core' => false,
        'icon' => 'fas fa-heartbeat',
        'suite' => 'students',
        'description' => 'Medical history, checkups, allergies and clinic visits held against the student record.',
    ],
    'apps_center' => [
        'name' => 'Apps Center',
        'is_core' => false,
        'icon' => 'fas fa-th',
        'suite' => 'admin',
        'description' => 'Small built-in utilities — whiteboard, converters and other day-to-day tools.',
    ],
    'ptm' => [
        'name' => 'Parent–Teacher Meetings',
        'is_core' => false,
        'icon' => 'fas fa-handshake',
        'suite' => 'engagement',
        'description' => 'Schedule PTMs, record attendance and teacher remarks, and track follow-ups.',
    ],
    'lesson_plan' => [
        'name' => 'Lesson Planner',
        'is_core' => false,
        'icon' => 'fas fa-clipboard-list',
        'suite' => 'academics',
        'description' => 'Plan lessons against the syllabus, submit for review and track curriculum coverage.',
    ],
    'digital_evaluation' => [
        'name' => 'Digital Evaluation (OSM)',
        'is_core' => false,
        'icon' => 'fas fa-pen-nib',
        'suite' => 'academics',
        'description' => 'Scan answer sheets and mark them on screen, with moderation and evaluator reports.',
    ],
    'qr_attendance' => [
        'name' => 'QR Code Attendance',
        'is_core' => false,
        'icon' => 'fas fa-qrcode',
        'suite' => 'operations',
        'description' => 'Kiosk-mode attendance where students scan a QR badge on arrival.',
    ],
    'assessment' => [
        'name' => 'Assessment',
        'is_core' => false,
        'icon' => 'fas fa-clipboard-check',
        'suite' => 'academics',
        'description' => 'Continuous and daily-test marks kept separate from the formal exam cycle.',
    ],
    'survey' => [
        'name' => 'Surveys & Feedback',
        'is_core' => false,
        'icon' => 'fas fa-poll',
        'suite' => 'engagement',
        'description' => 'Build questionnaires for parents, students or staff and read the responses.',
    ],
    'chat' => [
        'name' => 'Student–Teacher Chat',
        'is_core' => false,
        'icon' => 'fas fa-comment-dots',
        'suite' => 'engagement',
        'description' => 'Moderated messaging between teachers and parents or students.',
    ],
    'compliance' => [
        // Governance/orchestration layer over existing modules: statutory
        // document vault, readiness scores, government-report validation and
        // country/board Compliance Packs (India CBSE/State, Kenya CBC, Generic).
        // Non-core sellable add-on; backfilled into existing plans by migration.
        'name' => 'Compliance & Governance',
        'is_core' => false,
        'icon' => 'fas fa-shield-alt',
        'suite' => 'admin',
        'description' => 'Statutory document vault, readiness scoring and validation of government returns.',
    ],

    'cctv' => [
        // CCTV / Live Surveillance: live viewing of the existing IP-camera fleet
        // (biometric_devices where push_mode='camera', RTSP → MediaMTX → HLS) as
        // its own badged surface — a control-room wall for staff and, where the
        // school opts in, a class-scoped live view for parents. Pure streaming:
        // no recognition, no attendance writes.
        //
        // Registered here (and not only in Plan.features) so a school admin can
        // disable it per-school and so the superadmin module list shows it —
        // the `module:cctv` gate on both the web routes and the parent API reads
        // this registry first.
        'name' => 'CCTV / Live Surveillance',
        'is_core' => false,
        'icon' => 'fas fa-video',
        'suite' => 'operations',
        'description' => 'Live view of the school camera fleet as a control-room wall, and optionally for parents.',
    ],

    'engagement' => [
        // Engagement & Creatives: one publishable entity with a `kind`
        // (birthday card, festival banner, thought, ticker, slider, story,
        // pop-up, voice note) surfaced on the parent/staff app home. Reuses the
        // canvas designer, birthday crons and comms wallet. Non-core sellable
        // add-on; backfilled into existing plans by migration so no live school
        // loses it — only NEW plans can be created without it.
        'name' => 'Engagement & Creatives',
        'is_core' => false,
        'icon' => 'fas fa-bullhorn',
        'suite' => 'engagement',
        'description' => 'Birthday cards, festival banners and stories published to the parent and staff app home.',
    ],
];
