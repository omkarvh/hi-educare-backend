<?php

/*
|--------------------------------------------------------------------------
| ERP Navigator — map configuration
|--------------------------------------------------------------------------
|
| Presentation + classification metadata for the ERP Navigator
| (School > Explore, route school.explore). See docs/erp-navigator-plan.md.
|
| WHAT THIS FILE IS NOT: it is not an inventory. The list of screens is read
| live from master_menu_items via RoleMenuPayload, already filtered by plan
| features, disabled/restricted modules and the role's permissions. A new
| module that ships its menu migration appears in the Navigator with no edit
| here. This file only says how the derived inventory is GROUPED and LABELLED.
|
| Everything here is checked by `php artisan erp:map-doctor`, which reports
| unclassifiable screens, modules missing a description, and stale keys — so a
| new module announces itself instead of silently going missing.
|
*/

return [

    /*
    |--------------------------------------------------------------------------
    | Suites
    |--------------------------------------------------------------------------
    |
    | The top-level grouping shown as the Navigator's tabs and as the Ecosystem
    | Hub's category pills. Each module in config/modules.php carries a `suite`
    | key pointing at one of these. `order` drives display sequence.
    |
    | Colours are deliberately NOT hex values — each suite names a tpl token so
    | the whole page re-themes when a school changes its brand accent. See
    | public/css/erp-navigator.css.
    |
    */
    'suites' => [
        'students' => [
            'label' => 'Students',
            'icon' => 'fas fa-user-graduate',
            'order' => 1,
            'tone' => 'blue',
            'blurb' => 'Admission to alumni — the student record and everything filed against it.',
        ],
        'academics' => [
            'label' => 'Academics',
            'icon' => 'fas fa-book',
            'order' => 2,
            'tone' => 'violet',
            'blurb' => 'Classes and timetable through to exams, marks and report cards.',
        ],
        'finance' => [
            'label' => 'Finance & Fees',
            'icon' => 'fas fa-money-bill-wave',
            'order' => 3,
            'tone' => 'green',
            'blurb' => 'Collect fees, reconcile payments and keep the books.',
        ],
        'staff' => [
            'label' => 'Staff',
            'icon' => 'fas fa-users-cog',
            'order' => 4,
            'tone' => 'amber',
            'blurb' => 'Hiring to payroll, attendance and appraisals.',
        ],
        'operations' => [
            'label' => 'Operations',
            'icon' => 'fas fa-building',
            'order' => 5,
            'tone' => 'teal',
            'blurb' => 'The day-to-day campus — front desk, transport, library, hostel and devices.',
        ],
        'engagement' => [
            'label' => 'Engagement',
            'icon' => 'fas fa-bullhorn',
            'order' => 6,
            'tone' => 'pink',
            'blurb' => 'Everything that reaches a parent, student or teacher.',
        ],
        'admin' => [
            'label' => 'Admin & Settings',
            'icon' => 'fas fa-cog',
            'order' => 7,
            'tone' => 'slate',
            'blurb' => 'Configuration, governance, reports and the platform tools behind the school.',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Fallback module for unclassifiable screens
    |--------------------------------------------------------------------------
    |
    | A handful of cross-cutting screens (Backup Management, reports, profile)
    | belong to no gateable module. They are NOT added to config/modules.php,
    | because that registry is read by School::isModuleEnabled() and every key
    | there becomes something a plan can sell and a school can switch off.
    | They land in these synthetic modules instead, which render like any other
    | module card but gate nothing.
    |
    */
    'fallback_module' => 'system',

    'synthetic_modules' => [
        'system' => [
            'name' => 'System & Settings',
            'icon' => 'fas fa-sliders-h',
            'suite' => 'admin',
            'description' => 'School configuration, roles, backups, audit trail and the tools that keep the panel running.',
        ],
        'reports' => [
            'name' => 'Reports & Analytics',
            'icon' => 'fas fa-chart-bar',
            'suite' => 'admin',
            'description' => 'Cross-module reporting — every register, ledger and summary the school prints.',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Signal 2 — route-name prefix => module key
    |--------------------------------------------------------------------------
    |
    | Used only when a master_menu_items row has no module_key of its own
    | (19 of 274 screens at the time of writing — mostly module *dashboard*
    | rows that were seeded before module_key was populated).
    |
    | Longest prefix wins, so a specific entry can override a general one.
    | Prefixes are matched against the route NAME, not the URI.
    |
    */
    'route_prefixes' => [
        'school.transport.'          => 'transport',
        'school.hostel.'             => 'hostel',
        'school.library.'            => 'library',
        'school.cbc.'                => 'cbc',
        'school.online-exam.'        => 'online_exam',
        'school.fee-challans.'       => 'fees',
        'school.due-slips.'          => 'fees',
        'school.fee-audit.'          => 'fees',
        'school.comms.'              => 'communication',
        'school.parents.'            => 'student_info',
        'school.marksheet-remarks.'  => 'exams',
        'school.staff-id-card.'      => 'id_cards',
        'school.gallery.'            => 'engagement',
        'school.nsfw.'               => 'compliance',
        'school.backups.'            => 'system',
        'school.reports.'            => 'reports',
        'school.settings.'           => 'system',
        'school.roles.'              => 'system',
        'school.my-profile'          => 'system',

        // Cross-cutting settings screens whose master_menu_items.module_key was
        // cleared by 2026_08_14_120000 (it wrongly said 'student_info', which
        // filed School Settings under Student Information). They belong to no
        // sellable module, so they classify by route instead.
        'school.audit-trail.'        => 'system',
        'school.gateways.'           => 'system',
        'school.modules.'            => 'system',
        'school.subscription.'       => 'system',
    ],

    /*
    |--------------------------------------------------------------------------
    | Signal 3 — permission prefix => module key
    |--------------------------------------------------------------------------
    |
    | Last automatic signal before the fallback. Permissions are named
    | `module.object.verb` (fees.collect.manage, assessment.marks.publish), so
    | the first segment of whatever permission gates a route is a strong hint at
    | its module. The segment does not always equal the module key — this table
    | reconciles the two vocabularies. Segments that already match a key in
    | config/modules.php need no entry here.
    |
    */
    'permission_aliases' => [
        'student'      => 'student_info',
        'exam'         => 'exams',
        'accounting'   => 'accounts',
        'osm'          => 'digital_evaluation',
        'frontoffice'  => 'front_office',
        'staff'        => 'hr',
        'settings'     => 'system',
        'reports'      => 'reports',
        'gatepass'     => 'front_office',
        'visitor'      => 'front_office',
    ],

    /*
    |--------------------------------------------------------------------------
    | "What can I do?" — curated actions
    |--------------------------------------------------------------------------
    |
    | A shortlist of real jobs, phrased the way a person would say them, so the
    | Navigator can answer "I want to take a payment" without the user first
    | working out that the screen is called "Collect Fees".
    |
    | WHY THESE ARE HAND-WRITTEN. The original plan was to generate them from the
    | 213 Spatie permissions via a verb lexicon (module.object.verb ->
    | "Enter marks"). Measured against the real permission table that produces
    | roughly 120 usable phrases, 13 identical "View dashboard" entries, and half
    | a dozen like "Manage promote" / "Manage setup" / "Manage evaluate" — because
    | a permission list is an AUTHORIZATION vocabulary, not a task vocabulary.
    | `fees.assign.manage` describes what the system checks, not what a person is
    | trying to get done. So the words are curated; only the filtering is derived.
    |
    | NOTE THE MISSING `permission` KEY. It is deliberate: the permission is read
    | off the ROUTE TABLE at runtime (App\Support\MenuRoutePermissions), so this
    | list cannot drift from the gate the route actually enforces. Declare
    | `permission` explicitly ONLY for the handful of screens that authorize
    | inside the controller rather than in middleware — the route table reports
    | those as open when they are not. See MenuRoutePermissions' docblock.
    |
    | `module` gates the action on the school's entitlement. A stale route, an
    | unknown module or an unknown explicit permission is reported by
    | `php artisan erp:map-doctor`.
    |
    */
    'actions' => [
        ['label' => 'Admit a new student',      'route' => 'school.students.create',            'icon' => 'fas fa-user-plus',        'module' => 'student_info'],
        ['label' => 'Collect a fee payment',    'route' => 'school.collect-fees.index',         'icon' => 'fas fa-hand-holding-usd', 'module' => 'fees'],
        ['label' => 'Check pending dues',       'route' => 'school.due-fees.index',             'icon' => 'fas fa-file-invoice',     'module' => 'fees'],
        ['label' => 'Assign fees to students',  'route' => 'school.assign-fees.index',          'icon' => 'fas fa-tags',             'module' => 'fees'],
        ['label' => 'Take attendance',          'route' => 'school.student-attendance.index',   'icon' => 'fas fa-clipboard-check',  'module' => null],
        ['label' => 'Enter exam marks',         'route' => 'school.exam-marks.entry',           'icon' => 'fas fa-pen',              'module' => 'exams'],
        ['label' => 'Schedule an exam',         'route' => 'school.exam-schedule.index',        'icon' => 'fas fa-calendar-day',     'module' => 'exams'],
        ['label' => 'Generate a marksheet',     'route' => 'school.marksheet.index',            'icon' => 'fas fa-file-alt',         'module' => 'exams'],
        ['label' => 'Create the timetable',     'route' => 'school.timetable.index',            'icon' => 'fas fa-table',            'module' => 'academics'],
        ['label' => 'Promote students a year',  'route' => 'school.promote-students.index',     'icon' => 'fas fa-level-up-alt',     'module' => 'academics'],
        ['label' => 'Post a notice',            'route' => 'school.notices.create',             'icon' => 'fas fa-bullhorn',         'module' => 'communication'],
        ['label' => 'Send a broadcast message', 'route' => 'school.communicate.broadcast.create', 'icon' => 'fas fa-paper-plane',    'module' => 'communication',
            // Authorizes in the controller, so the route table reads as open.
            'permission' => 'communicate.manage'],
        ['label' => 'Issue a certificate',      'route' => 'school.generate-document.index',    'icon' => 'fas fa-certificate',      'module' => 'certificates'],
        ['label' => 'Print student ID cards',   'route' => 'school.id-cards.students',          'icon' => 'fas fa-id-card',          'module' => 'id_cards'],
        ['label' => 'Set homework',             'route' => 'school.study-center.homework.index', 'icon' => 'fas fa-book-open',       'module' => 'homework'],
        ['label' => 'Add a staff member',       'route' => 'school.staff.index',                'icon' => 'fas fa-user-tie',         'module' => 'hr',
            // Authorizes in the controller, so the route table reads as open.
            'permission' => 'hr.staff.manage'],
        ['label' => 'Manage transport routes',  'route' => 'school.transport.routes.index',     'icon' => 'fas fa-bus',              'module' => 'transport'],
        ['label' => 'Manage parent logins',     'route' => 'school.parents.index',              'icon' => 'fas fa-users',            'module' => 'student_info'],
        ['label' => 'Record a student exit',    'route' => 'school.student-exits.index',        'icon' => 'fas fa-sign-out-alt',     'module' => 'student_info'],

        // Added after per-role testing showed librarian and receptionist with an
        // empty list — the shortlist had no front-desk or library work in it.
        ['label' => 'Issue or return a book',   'route' => 'school.library.issue-return.index', 'icon' => 'fas fa-book-reader',      'module' => 'library'],
        ['label' => 'Log a visitor',            'route' => 'school.front-office.visitor-logs.index', 'icon' => 'fas fa-door-open',   'module' => 'front_office'],
        ['label' => 'Record an admission enquiry', 'route' => 'school.front-office.admission-enquiries.index', 'icon' => 'fas fa-question-circle', 'module' => 'front_office'],
        ['label' => 'Log a complaint',          'route' => 'school.front-office.complaints.index', 'icon' => 'fas fa-exclamation-circle', 'module' => 'front_office'],
        ['label' => 'Work the lead pipeline',   'route' => 'school.leads.board',                'icon' => 'fas fa-funnel-dollar',    'module' => 'lead_management'],
        ['label' => 'Verify a gate pass',       'route' => 'school.front-office.gate-passes.gate', 'icon' => 'fas fa-shield-alt',     'module' => 'front_office'],

        ['label' => 'View reports',             'route' => 'school.reports.index',              'icon' => 'fas fa-chart-bar',        'module' => null],
    ],

    /*
    |--------------------------------------------------------------------------
    | School Journey — the recommended lifecycle, with live setup state
    |--------------------------------------------------------------------------
    |
    | The strip along the top of the Navigator. Each step declares `required`
    | sentinels resolved by App\Services\ErpMap\JourneyStatus against the
    | logged-in user's school — the same pattern SchoolSettingsHubStatus uses
    | for the Settings Command Center, including its rule that any missing
    | column or relation reads as "not done" rather than throwing.
    |
    | Every check is a cheap EXISTS. No counts, no aggregates: the strip answers
    | "has this been started at all", not "how much of it is there".
    |
    | `module` gates the step on the SCHOOL's entitlement (School::isModuleEnabled),
    | not on the viewer's role — a school without Transport should not be told it
    | has an unfinished Transport step. `null` means the step always applies.
    |
    | ORDERING is the recommended setup order, not an enforced sequence. Steps
    | are independent and a school can do them in any order; the numbering only
    | says which order usually hurts least.
    |
    | NOTE ON "Reports": deliberately not a step. Reports have no setup state —
    | they are an output of the ten steps below, available the moment there is
    | data to report on, so a "done / not done" badge would be meaningless.
    |
    */
    'journey' => [
        [
            'key' => 'setup',
            'label' => 'Set up the school',
            'caption' => 'Profile, branding and the academic session',
            'icon' => 'fas fa-school',
            'required' => ['@school_profile', '@academic_session'],
            'route' => 'school.onboarding.index',
            'cta' => 'Open the setup wizard',
            'module' => null,
        ],
        [
            'key' => 'academics',
            'label' => 'Classes & subjects',
            'caption' => 'Classes, sections and the subject list',
            'icon' => 'fas fa-layer-group',
            'required' => ['@classes', '@subjects'],
            'route' => 'school.classes.index',
            'cta' => 'Manage classes',
            'module' => 'academics',
        ],
        [
            'key' => 'staff',
            'label' => 'Add your staff',
            'caption' => 'Teachers and the rest of the team',
            'icon' => 'fas fa-users-cog',
            'required' => ['@staff'],
            'route' => 'school.staff.index',
            'cta' => 'Manage staff',
            'module' => 'hr',
        ],
        [
            'key' => 'admissions',
            'label' => 'Admit students',
            'caption' => 'Student records and their guardians',
            'icon' => 'fas fa-user-plus',
            'required' => ['@students'],
            'route' => 'school.students.create',
            'cta' => 'Admit a student',
            'module' => 'student_info',
        ],
        [
            'key' => 'timetable',
            'label' => 'Build the timetable',
            'caption' => 'Periods, and who teaches what when',
            'icon' => 'fas fa-calendar-alt',
            'required' => ['@timetable'],
            'route' => 'school.timetable.index',
            'cta' => 'Open the timetable',
            'module' => 'academics',
        ],
        [
            'key' => 'attendance',
            'label' => 'Take attendance',
            'caption' => 'Daily student attendance',
            'icon' => 'fas fa-clipboard-check',
            'required' => ['@attendance'],
            'route' => 'school.student-attendance.index',
            'cta' => 'Mark attendance',
            'module' => null,
        ],
        [
            'key' => 'fees',
            'label' => 'Set up & collect fees',
            'caption' => 'Fee structure, assignment and receipts',
            'icon' => 'fas fa-money-bill-wave',
            'required' => ['@fee_structure'],
            'route' => 'school.fee-setup-wizard.index',
            'cta' => 'Open the fee wizard',
            'module' => 'fees',
        ],
        [
            'key' => 'exams',
            'label' => 'Run exams',
            'caption' => 'Schedule, marks entry and results',
            'icon' => 'fas fa-graduation-cap',
            'required' => ['@exams'],
            'route' => 'school.exam-setup-wizard.index',
            'cta' => 'Open the exam wizard',
            'module' => 'exams',
        ],
        [
            'key' => 'communication',
            'label' => 'Reach parents',
            'caption' => 'Notices, SMS, WhatsApp and app push',
            'icon' => 'fas fa-bullhorn',
            'required' => ['@notices'],
            'route' => 'school.notices.index',
            'cta' => 'Post a notice',
            'module' => 'communication',
        ],
        [
            'key' => 'transport',
            'label' => 'Run transport',
            'caption' => 'Routes, stops and vehicles',
            'icon' => 'fas fa-bus',
            'required' => ['@transport_routes'],
            'route' => 'school.transport.routes.index',
            'cta' => 'Manage routes',
            'module' => 'transport',
        ],
        [
            'key' => 'apps',
            'label' => 'Go mobile',
            'caption' => 'Parent logins for the mobile apps',
            'icon' => 'fas fa-mobile-alt',
            'required' => ['@parent_logins'],
            'route' => 'school.parents.index',
            'cta' => 'Manage parent logins',
            'module' => null,
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Connection graph — "how everything connects"
    |--------------------------------------------------------------------------
    |
    | THE ONE HAND-CURATED THING IN THIS FILE. Everything else the Navigator
    | shows is derived from the live menu/permission/module tables; this is not,
    | because no amount of reflection produces it truthfully:
    |
    |   - Eloquent-relation reflection yields an accurate but unreadable graph
    |     (every pivot, every `belongsTo school`) and says nothing about which
    |     way a workflow runs.
    |   - "Two modules share a model" over-connects: nearly everything in the
    |     system touches Student.
    |
    | Edges are UNDIRECTED — [module_a, module_b, label] — and the label is one
    | plain sentence that must read correctly from BOTH ends, because the card
    | for either module shows the same text. "Fees are assigned to each student"
    | works whether you arrived from Fees or from Students.
    |
    | An edge naming a module the school has not bought, or a role cannot see,
    | is dropped at render time — connections are always filtered to the modules
    | actually visible in that map. An edge naming a module key that does not
    | exist at all is a typo, and `php artisan erp:map-doctor` reports it.
    |
    | This changes maybe twice a year. Adding a module does NOT require an edit
    | here; the module simply appears with no connections until someone decides
    | what it connects to (which the doctor command will nag about).
    |
    */
    'edges' => [

        // ── The student record is the spine: most workflows hang off it ──
        ['student_info', 'academics',       'Every student sits in a class and section'],
        ['student_info', 'fees',            'Fees are assigned to each student'],
        ['student_info', 'exams',           'Marks are recorded against the student'],
        ['student_info', 'certificates',    'Transfer and bonafide certificates print from the student record'],
        ['student_info', 'id_cards',        'ID cards print from the student record'],
        ['student_info', 'health_records',  'Medical history is held against the student'],
        ['student_info', 'transport',       'Students are assigned to a route and stop'],
        ['student_info', 'hostel',          'Boarders are allocated a room and bed'],
        ['student_info', 'library',         'Books are issued to a student'],
        ['student_info', 'homework',        'Homework is set for the student\'s class'],
        ['student_info', 'communication',   'Notices and reminders reach the student\'s guardians'],
        ['student_info', 'lead_management', 'An admission enquiry converts into a student'],
        ['student_info', 'qr_attendance',   'Scanning a badge marks the student present'],
        ['student_info', 'biometric',       'Device punches mark the student present'],
        ['student_info', 'compliance',      'Government returns are built from student data'],

        // ── Academics drives everything taught ──
        ['academics', 'exams',           'Exams are scheduled per class and subject'],
        ['academics', 'homework',        'Homework follows the class timetable'],
        ['academics', 'lesson_plan',     'Lessons are planned against the timetable'],
        ['academics', 'online_exam',     'Online tests target a class and subject'],
        ['academics', 'assessment',      'Continuous marks follow the subject list'],
        ['academics', 'cbc',             'Competencies map onto classes and subjects'],
        ['academics', 'study_center',    'Study material is shared by class'],
        ['academics', 'live_class',      'Live classes follow the timetable'],
        ['academics', 'fees',            'Fee structures are defined per class'],
        ['academics', 'hr',              'Teachers are allotted classes and subjects'],

        // ── Exams to results ──
        ['exams', 'certificates',       'Report cards and marksheets print from published results'],
        ['exams', 'digital_evaluation', 'Scanned answer sheets are marked on screen and feed results'],
        ['exams', 'communication',      'Published results are pushed to parents'],
        ['exams', 'assessment',         'Continuous marks sit alongside formal exam marks'],
        ['exams', 'cbc',                'Competency reports replace mark sheets on a CBC curriculum'],

        // ── Money ──
        ['fees', 'accounts',       'Every receipt posts to the ledger'],
        ['fees', 'communication',  'Due reminders go out by SMS, WhatsApp and app'],
        ['fees', 'transport',      'Route fares are billed with school fees'],
        ['fees', 'hostel',         'Hostel charges are billed with school fees'],
        ['accounts', 'inventory',  'Purchases and sales post to the ledger'],
        ['accounts', 'asset_management', 'Depreciation and disposal post to the ledger'],
        ['accounts', 'hr',         'Payroll posts to the ledger'],

        // ── Staff ──
        ['hr', 'biometric',   'Staff attendance comes from the device fleet'],
        ['hr', 'lesson_plan', 'Teachers submit lesson plans for review'],
        ['hr', 'compliance',  'Staff qualification records feed statutory returns'],

        // ── Reaching people ──
        ['communication', 'ptm',        'Meeting invitations and reminders are sent out'],
        ['communication', 'engagement', 'Cards, banners and stories publish to the app home'],
        ['communication', 'survey',     'Surveys are delivered to parents, students and staff'],
        ['communication', 'website',    'Notices and events publish to the public site'],
        ['ptm', 'exams',                'Meetings are usually called around results'],

        // ── Front of house ──
        ['front_office', 'lead_management', 'Walk-in and phone enquiries become leads'],
        ['front_office', 'student_info',    'Admissions start at the front desk'],
        ['website', 'lead_management',      'Online enquiry forms create leads'],

        // ── Governance ──
        ['compliance', 'academics', 'Class and subject structure is reported to the board'],

        // ── Added after erp:map-doctor reported these modules as islands ──
        ['chat', 'student_info',        'Message threads are tied to a student and their teacher'],
        ['chat', 'communication',       'Direct messages sit alongside broadcast notices'],
        ['cctv', 'biometric',           'Both run on the same camera and device fleet'],
        ['knowledge_base', 'communication', 'Help articles answer what parents would otherwise phone about'],
    ],

    /*
    |--------------------------------------------------------------------------
    | Spine — the objects most workflows hang off
    |--------------------------------------------------------------------------
    |
    | Offered as the default hubs in the "how it connects" view, in this order.
    | The first one visible in the current map becomes the opening hub. Any
    | module can be focused; these are just the ones worth offering first.
    |
    */
    'spine' => ['student_info', 'academics', 'fees', 'exams', 'hr'],

    /*
    |--------------------------------------------------------------------------
    | Role switcher ("I am a…")
    |--------------------------------------------------------------------------
    |
    | The switcher lists the school-panel roles from the Spatie table, so a role
    | added in School > Roles appears with no edit here. These keys only supply
    | presentation and a safety exclusion list.
    |
    | `exclude` keeps non-panel guards out of the switcher: parents, students and
    | drivers use entirely different menu builders (buildParentMenu / the apps),
    | so their maps are not comparable and previewing them here would be a lie.
    |
    */
    'roles' => [
        'exclude' => ['superadmin', 'super_admin', 'parent', 'student', 'driver'],

        'icons' => [
            'school_admin'    => 'fas fa-user-shield',
            'teacher'         => 'fas fa-chalkboard-teacher',
            'accountant'      => 'fas fa-calculator',
            'librarian'       => 'fas fa-book-reader',
            'receptionist'    => 'fas fa-concierge-bell',
            'security'        => 'fas fa-user-lock',
            'lead_counsellor' => 'fas fa-funnel-dollar',
        ],

        'icon_default' => 'fas fa-user-tag',
    ],

];
