<?php

/*
|--------------------------------------------------------------------------
| Storage Center — module & file-type maps
|--------------------------------------------------------------------------
|
| The Storage Center (superadmin) breaks disk usage down by "module". Media
| files use flat hashed names, so the natural unit is the top-level folder
| under a media disk (storage/app/public/* and storage/app/private/*). This
| file maps each known folder to a friendly label, icon and parent module so
| the dashboard reads in product terms ("Students", "Finance") instead of raw
| folder slugs. Unmapped folders fall back to a humanized name automatically,
| so adding a new upload folder never breaks the page — you just get a nicer
| label by adding a row here.
|
| Keep this in sync with config/media.php folder constants when new media
| folders are introduced.
|
*/

return [

    /*
    |----------------------------------------------------------------------
    | folder slug => [label, icon (FontAwesome), module group]
    |----------------------------------------------------------------------
    | `module` groups several folders under one product area so the
    | dashboard can roll them up. `icon` is a Font Awesome class fragment.
    */
    'folders' => [

        // --- Students -----------------------------------------------------
        'student_photos'         => ['label' => 'Student Photos',        'icon' => 'fa-user-graduate', 'module' => 'Students'],
        'admission_photos'       => ['label' => 'Admission Photos',      'icon' => 'fa-id-badge',      'module' => 'Students'],
        'student_documents'      => ['label' => 'Student Documents',     'icon' => 'fa-folder-open',   'module' => 'Students'],

        // --- HR / Staff ---------------------------------------------------
        'staff_photos'           => ['label' => 'Staff Photos',          'icon' => 'fa-user-tie',      'module' => 'Human Resource'],
        'staff_documents'        => ['label' => 'Staff Documents',       'icon' => 'fa-folder-open',   'module' => 'Human Resource'],
        'biometric-snapshots'    => ['label' => 'Biometric Snapshots',   'icon' => 'fa-fingerprint',   'module' => 'Human Resource'],

        // --- Academics / Study Center ------------------------------------
        'homework_attachments'   => ['label' => 'Homework Attachments',  'icon' => 'fa-paperclip',     'module' => 'Academics'],
        'homework_submissions'   => ['label' => 'Homework Submissions',  'icon' => 'fa-file-upload',   'module' => 'Academics'],
        'classwork_attachments'  => ['label' => 'Classwork Attachments', 'icon' => 'fa-chalkboard',    'module' => 'Academics'],
        'study_materials'        => ['label' => 'Study Materials',       'icon' => 'fa-book-reader',   'module' => 'Academics'],

        // --- Exams / Certificates ----------------------------------------
        'question_attachments'   => ['label' => 'Question Attachments',  'icon' => 'fa-photo-video',   'module' => 'Examinations'],
        'uploaded_marksheets'    => ['label' => 'Uploaded Marksheets',   'icon' => 'fa-file-invoice',  'module' => 'Examinations'],
        'marksheets'             => ['label' => 'Generated Marksheets',  'icon' => 'fa-file-invoice',  'module' => 'Examinations'],
        'osm'                    => ['label' => 'Online Exam / OSM',     'icon' => 'fa-laptop',        'module' => 'Examinations'],
        'certificate-thumbnails' => ['label' => 'Certificate Thumbs',    'icon' => 'fa-certificate',   'module' => 'Certificates'],
        'template-thumbnails'    => ['label' => 'Template Thumbnails',    'icon' => 'fa-images',        'module' => 'Certificates'],
        'school-templates'       => ['label' => 'School Templates',      'icon' => 'fa-palette',       'module' => 'Certificates'],
        'card-assets'            => ['label' => 'ID Card Assets',        'icon' => 'fa-id-card',       'module' => 'Certificates'],
        'signatures'             => ['label' => 'Signatures',            'icon' => 'fa-signature',     'module' => 'Certificates'],

        // --- Finance & Fees ----------------------------------------------
        'payment_proofs'         => ['label' => 'Payment Proofs',        'icon' => 'fa-receipt',       'module' => 'Finance & Fees'],
        'subscription_proofs'    => ['label' => 'Subscription Proofs',   'icon' => 'fa-receipt',       'module' => 'Finance & Fees'],
        'expense_attachments'    => ['label' => 'Expense Attachments',   'icon' => 'fa-file-invoice-dollar', 'module' => 'Finance & Fees'],
        'income_attachments'     => ['label' => 'Income Attachments',    'icon' => 'fa-file-invoice-dollar', 'module' => 'Finance & Fees'],

        // --- Branding -----------------------------------------------------
        'logos'                  => ['label' => 'Logos',                 'icon' => 'fa-image',         'module' => 'Branding'],
        'branding'               => ['label' => 'Branding Assets',       'icon' => 'fa-paint-brush',   'module' => 'Branding'],
        'favicons'               => ['label' => 'Favicons',              'icon' => 'fa-star',          'module' => 'Branding'],
        'login_backgrounds'      => ['label' => 'Login Backgrounds',     'icon' => 'fa-image',         'module' => 'Branding'],

        // --- Website & Content -------------------------------------------
        'gallery'                => ['label' => 'Photo Gallery',         'icon' => 'fa-images',        'module' => 'Website & Content'],
        'blog'                   => ['label' => 'Blog',                  'icon' => 'fa-blog',          'module' => 'Website & Content'],
        'landing-page'           => ['label' => 'Landing Page',          'icon' => 'fa-bullhorn',      'module' => 'Website & Content'],
        'school-website'         => ['label' => 'School Websites',       'icon' => 'fa-globe',         'module' => 'Website & Content'],

        // --- School / Front Office ---------------------------------------
        'schools'                => ['label' => 'School Assets',         'icon' => 'fa-school',        'module' => 'School'],
        'school_qrs'             => ['label' => 'School QR Codes',       'icon' => 'fa-qrcode',        'module' => 'School'],
        'visitor_photos'         => ['label' => 'Visitor Photos',        'icon' => 'fa-user-clock',    'module' => 'Front Office'],

        // --- Platform / System -------------------------------------------
        'ai-chatbot'             => ['label' => 'AI Chatbot',            'icon' => 'fa-robot',         'module' => 'AI & Content'],
        'imports'                => ['label' => 'Data Imports',          'icon' => 'fa-file-import',   'module' => 'System'],
        'app-releases'           => ['label' => 'App Releases',          'icon' => 'fa-mobile-alt',    'module' => 'App Distribution'],
        'apps'                   => ['label' => 'App Builds',            'icon' => 'fa-mobile-alt',    'module' => 'App Distribution'],
        'updates'                => ['label' => 'Software Updates',      'icon' => 'fa-cloud-download-alt', 'module' => 'System'],
        'test_assets'            => ['label' => 'Test Assets',           'icon' => 'fa-vial',          'module' => 'System'],
    ],

    /*
    |----------------------------------------------------------------------
    | file extension => category
    |----------------------------------------------------------------------
    | Drives the "By file type" breakdown. Extensions are lower-cased before
    | lookup; anything not listed rolls up into "Other".
    */
    'file_types' => [
        'images'    => ['jpg', 'jpeg', 'png', 'gif', 'webp', 'bmp', 'svg', 'avif', 'ico', 'heic'],
        'pdf'       => ['pdf'],
        'documents' => ['doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx', 'csv', 'txt', 'rtf', 'odt', 'ods'],
        'video'     => ['mp4', 'mov', 'avi', 'mkv', 'webm', 'flv', 'wmv', '3gp'],
        'audio'     => ['mp3', 'wav', 'ogg', 'm4a', 'aac', 'flac'],
        'archives'  => ['zip', 'rar', '7z', 'tar', 'gz', 'bz2'],
    ],

    /*
    |----------------------------------------------------------------------
    | Orphan detection — CURATED, SAFE subset only
    |----------------------------------------------------------------------
    | A folder is eligible for orphan detection ONLY if every file in it can be
    | mapped to a database column with high confidence. Columns store the full
    | path relative to the disk (e.g. "student_photos/abc.jpg", from ->store()),
    | so we compare on the relative path. List EVERY column that can reference a
    | file in the folder — missing one would flag a live file as an orphan.
    |
    | Each entry may list multiple {table, columns} references. Every reference
    | is verified with Schema::hasTable/hasColumn at scan time and skipped if it
    | no longer exists (a folder with any unresolved reference is not offered).
    |
    | Folders NOT listed here are never offered for orphan deletion — the risk
    | of deleting a live file with an incomplete map is too high.
    */
    'orphan_maps' => [
        'student_photos' => [
            'disk'       => 'public',
            'references' => [
                ['table' => 'students', 'columns' => ['photo', 'father_photo', 'mother_photo']],
            ],
        ],
        'staff_photos' => [
            'disk'       => 'public',
            'references' => [
                ['table' => 'staff', 'columns' => ['photo']],
            ],
        ],
        'logos' => [
            'disk'       => 'public',
            'references' => [
                ['table' => 'schools', 'columns' => ['logo']],
            ],
        ],
    ],

    /*
    | Files younger than this many days are never flagged as orphans (they may
    | belong to an in-flight record not yet saved).
    */
    'orphan_min_age_days' => 7,

    /*
    | Rotated log files older than this many days are eligible for "Prune Logs".
    | The active laravel.log is always kept.
    */
    'log_keep_days' => 14,
];
