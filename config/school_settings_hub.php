<?php

/*
|--------------------------------------------------------------------------
| School Settings Command Center — Section Registry
|--------------------------------------------------------------------------
|
| Single source of truth for the SCHOOL ADMIN "Settings Command Center"
| drawer (mirrors the superadmin config/settings_hub.php). The left nav, the
| AJAX panel loader (School\SettingsHubController@section) and the link-cards
| all read from here.
|
| Each section declares a `mode`:
|   'native' — a panel loaded via AJAX and saved inline (fetch -> toast). It
|              renders either a purpose-built view (`view` => sections/<x>.blade.php)
|              OR an EXISTING settings tab partial (`partial` => full view name),
|              posting to the school's real settings endpoints. (Phase 2.)
|   'link'   — a docs card (_link_card.blade.php) that opens the existing full
|              page via `open_route`. Used for the heavy standalone modules
|              (Notifications, Telegram, Gateways, Roles, Backup, Biometric…).
|
| `required` drives the setup-completion ring/dots via SchoolSettingsHubStatus.
| Each entry is a sentinel resolved there against the logged-in user's School.
|
| Flip `mode`/swap `open_route` here to recompose the center — nothing else changes.
|
*/

return [

    'groups' => [

        [
            'label' => 'School',
            'sections' => [

                // Native inline-save panels (Phase 2). Each posts to its own focused
                // endpoint (SettingController@update{Profile,Finance,Attendance,Security})
                // so saving one panel never touches another panel's fields.
                'profile' => [
                    'label' => 'Profile & Branding', 'icon' => 'fas fa-university', 'mode' => 'native',
                    'view' => 'profile',
                    'open_route' => 'school.settings.index',
                    'required' => ['@school_profile'],
                    'blurb' => 'School name, contact details, logo, favicon and principal signature.',
                ],

                'finance' => [
                    'label' => 'System & Formats', 'icon' => 'fas fa-sliders-h', 'mode' => 'native',
                    'view' => 'finance',
                    'open_route' => 'school.settings.index',
                    'blurb' => 'Dashboard theme, currency, receipt template and fee/admission/roll numbering.',
                ],

                'attendance' => [
                    'label' => 'Attendance', 'icon' => 'fas fa-clock', 'mode' => 'native',
                    'view' => 'attendance',
                    'open_route' => 'school.settings.index',
                    'blurb' => 'Staff geolocation, punch-time windows and biometric late-detection.',
                ],

                // Sits next to Attendance deliberately: the exit cutoffs below decide
                // whether a mid-day exit becomes a Half Day or an Absent.
                'gate_pass' => [
                    'label' => 'Gate & Exits', 'icon' => 'fas fa-door-open', 'mode' => 'native',
                    'view' => 'gate_pass',
                    'open_route' => 'school.front-office.gate-passes.index',
                    'blurb' => 'Gate names, approval, exit cutoffs and what a mid-day exit does to attendance.',
                ],

                'security' => [
                    'label' => 'Security', 'icon' => 'fas fa-shield-alt', 'mode' => 'native',
                    'view' => 'security',
                    'open_route' => 'school.settings.index',
                    'blurb' => 'Login OTP and portal maintenance mode.',
                ],

                'terminology' => [
                    'label' => 'Academic Wording', 'icon' => 'fas fa-language', 'mode' => 'native',
                    'view' => 'terminology',
                    'open_route' => 'school.settings.index',
                    'blurb' => 'Say Year/Form or Grade/Stream instead of Class/Section, across the panel and the apps.',
                ],

            ],
        ],

        [
            'label' => 'Communications',
            'sections' => [

                'notifications' => [
                    'label' => 'Notifications', 'icon' => 'fas fa-bell', 'mode' => 'link',
                    'open_route' => 'school.settings.notifications',
                    'required' => ['@mail_configured'],
                    'blurb' => 'Choose which events notify parents/staff and configure Mail (SMTP), SMS & WhatsApp.',
                    'bullets' => [
                        'Per-event Email / SMS / WhatsApp / Push toggles',
                        'SMTP mail server with a live test-email tool',
                        'Customize the message template for each event',
                    ],
                ],

                'telegram' => [
                    'label' => 'Telegram Bot', 'icon' => 'fab fa-telegram', 'mode' => 'link',
                    'open_route' => 'school.settings.telegram',
                    'required' => ['@telegram'],
                    'blurb' => 'Connect a Telegram bot to broadcast alerts, with validate & test-message tools.',
                    'bullets' => ['Validate the bot token', 'Send a test Telegram message'],
                ],

                'social_media' => [
                    'label' => 'Social Media', 'icon' => 'fas fa-share-alt', 'mode' => 'link',
                    'open_route' => 'school.settings.social-media',
                    'blurb' => 'Connect a Facebook/Instagram page to auto-publish notices and events.',
                    'bullets' => ['Connect / disconnect a page via OAuth', 'Post a test update to verify the link'],
                ],

            ],
        ],

        [
            'label' => 'Payments',
            'sections' => [

                'gateways' => [
                    'label' => 'Payment Gateway', 'icon' => 'fas fa-credit-card', 'mode' => 'native',
                    'view' => 'gateways',
                    'open_route' => 'school.gateways.index',
                    'required' => ['@active_gateway'],
                    'blurb' => 'Pick a payment gateway and enter your credentials to collect fees online.',
                ],

            ],
        ],

        [
            'label' => 'Platform',
            'sections' => [

                'modules' => [
                    'label' => 'Modules', 'icon' => 'fas fa-th-large', 'mode' => 'link',
                    'open_route' => 'school.modules.index',
                    'blurb' => 'Turn optional modules on or off for your school.',
                    'bullets' => ['Enable only the features you use', 'Declutter the sidebar for your staff'],
                ],

                'roles' => [
                    'label' => 'Roles & Permissions', 'icon' => 'fas fa-user-shield', 'mode' => 'link',
                    'open_route' => 'school.roles.index',
                    'blurb' => 'Create staff roles and control exactly what each role can access.',
                    'bullets' => ['Add custom roles', 'Grant granular per-feature permissions'],
                ],

                'custom_fields' => [
                    'label' => 'Custom Fields', 'icon' => 'fas fa-stream', 'mode' => 'link',
                    'open_route' => 'school.custom-fields.index',
                    'blurb' => 'Add your own fields to student & staff records.',
                    'bullets' => ['Define extra data fields', 'Capture information specific to your school'],
                ],

                'admission' => [
                    'label' => 'Admission Form', 'icon' => 'fas fa-file-signature', 'mode' => 'link',
                    'open_route' => 'school.admission-settings.index',
                    'blurb' => 'Design the online admission enquiry form fields and behaviour.',
                    'bullets' => ['Add / edit / reorder form fields', 'Control which fields are required'],
                ],

                // Points at the builder, not the Full-HTML escape hatch: the
                // website is its own top-level module now, and this tile is only
                // a shortcut into it.
                'landing' => [
                    'label' => 'School Website', 'icon' => 'fas fa-globe', 'mode' => 'link',
                    'open_route' => 'school.website.dashboard',
                    'blurb' => "Build and edit your school's public website.",
                    'bullets' => ['Pages, hero slides, facilities and testimonials', 'Ready-made templates, colours and branding'],
                ],

            ],
        ],

        [
            'label' => 'Advanced',
            'sections' => [

                'biometric' => [
                    'label' => 'Biometric Devices', 'icon' => 'fas fa-fingerprint', 'mode' => 'link',
                    'open_route' => 'school.biometric.devices.index',
                    'blurb' => 'Register and monitor biometric attendance devices.',
                    'bullets' => ['Add devices and map users', 'Watch live punches and logs'],
                ],

                'qr_attendance' => [
                    'label' => 'QR Attendance', 'icon' => 'fas fa-qrcode', 'mode' => 'link',
                    'open_route' => 'school.qr-attendance.settings',
                    'blurb' => 'Configure QR / barcode based attendance capture.',
                    'bullets' => ['Set punch windows and rules', 'Control who can scan and mark'],
                ],

                'backup' => [
                    'label' => 'Backup', 'icon' => 'fas fa-database', 'mode' => 'link',
                    'open_route' => 'school.backups.index',
                    'blurb' => "Create and download backups of your school's data.",
                    'bullets' => ['Generate an on-demand backup', 'Download or schedule backups'],
                ],

            ],
        ],

    ],

];
