<?php

/*
|--------------------------------------------------------------------------
| System Requirements Manifest
|--------------------------------------------------------------------------
|
| Single source of truth for what this application needs from its hosting
| environment. Evaluated by App\Services\SystemCompatibility and rendered
| as the Compatibility Matrix in the superadmin System Health Center.
|
| Keep this in sync with composer.json and the customer hosting guide.
|
*/

return [

    // Supported PHP range. Below min_version the app will not run; at or above
    // unsupported_from it has not been tested against this release, so we fail
    // the check rather than let the customer discover it in production.
    'php' => [
        'min_version'      => '8.3.0',
        'tested_up_to'     => '8.4',
        'unsupported_from' => '8.5.0',
    ],

    // Extensions the app cannot run without.
    'extensions' => [
        'required' => [
            'bcmath', 'ctype', 'curl', 'dom', 'fileinfo', 'gd', 'json',
            'mbstring', 'openssl', 'pdo_mysql', 'tokenizer', 'xml', 'zip',
        ],
        // Missing these degrades specific features but does not break the app.
        'recommended' => [
            'intl'   => 'Locale-aware number and date formatting',
            'exif'   => 'Image orientation detection for uploaded photos',
            'imagick' => 'Higher-quality image processing (falls back to GD)',
        ],
    ],

    // PHP functions that hosts commonly disable; each maps to what breaks.
    'functions' => [
        'required' => [
            'symlink' => 'Creating the public storage link (logos, uploads, certificates)',
            'proc_open' => 'Running background maintenance commands',
        ],
        'recommended' => [
            // Backups do NOT need this: DatabaseDumpService is pure PHP/PDO and
            // never shells out to mysqldump, by design, for shared hosting.
            'shell_exec' => 'Server RAM metrics and the face-recognition Node check',
        ],
    ],

    // Paths the web server user must be able to write to.
    'writable_paths' => [
        'storage',
        'storage/logs',
        'storage/app',
        'storage/framework',
        'bootstrap/cache',
    ],

    // Minimum php.ini values. Sizes in bytes; time in seconds.
    'ini' => [
        'memory_limit' => ['min' => 128 * 1024 * 1024, 'label' => '128M', 'why' => 'Report generation and bulk imports'],
        'upload_max_filesize' => ['min' => 20 * 1024 * 1024, 'label' => '20M', 'why' => 'Uploading study material, logos and update packages'],
        'post_max_size' => ['min' => 20 * 1024 * 1024, 'label' => '20M', 'why' => 'Form submissions with file attachments'],
        'max_execution_time' => ['min' => 60, 'label' => '60', 'why' => 'System updates and large exports', 'unit' => 'seconds'],
    ],
];
