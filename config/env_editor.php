<?php

/*
|--------------------------------------------------------------------------
| Environment Editor Schema
|--------------------------------------------------------------------------
|
| Drives the guided .env editor in the Infrastructure Center. Each group is a
| tab/section; each key is a typed field with validation + help text. This is
| the ALLOW-LIST: only keys listed here can be written from the UI. Any key
| present in .env but not listed here is shown read-only ("unmanaged") so the
| operator can see it but a bad edit can't corrupt it.
|
| Field shape:
|   'KEY' => [
|       'label'    => 'Human label',
|       'type'     => 'string|bool|select|url|int|secret|email',
|       'options'  => ['a', 'b'],          // select only
|       'secret'   => true,                // mask value, keep on blank submit
|       'rules'    => 'nullable|string',   // Laravel validation for the value
|       'help'     => 'One-line explanation shown under the field.',
|       'danger'   => true,                // show "can break the site" confirm
|   ]
|
| bool fields are written as literal true/false. Values with spaces are quoted
| automatically by the controller.
|
*/

return [

    'groups' => [

        'application' => [
            'label' => 'Application',
            'icon' => 'fas fa-cube',
            'keys' => [
                'APP_NAME' => [
                    'label' => 'Application Name', 'type' => 'string',
                    'rules' => 'nullable|string|max:255',
                    'help' => 'Shown in the browser tab, emails and notifications.',
                ],
                'APP_URL' => [
                    'label' => 'Application URL', 'type' => 'url',
                    'rules' => 'nullable|url|max:500', 'danger' => true,
                    'help' => 'Must match the address users visit — affects payment callbacks, WhatsApp links and asset URLs.',
                ],
                'APP_ENV' => [
                    'label' => 'Server Mode', 'type' => 'select',
                    'options' => ['local', 'staging', 'production'],
                    'rules' => 'nullable|in:local,staging,production', 'danger' => true,
                    'help' => 'Production enables caching and hides errors.',
                ],
                'APP_DEBUG' => [
                    'label' => 'Debug Mode', 'type' => 'bool', 'rules' => 'nullable|in:true,false',
                    'danger' => true,
                    'help' => 'Never ON in production — it exposes secrets when a page crashes.',
                ],
                'APP_TIMEZONE' => [
                    'label' => 'Timezone', 'type' => 'string', 'rules' => 'nullable|string|max:64',
                    'help' => 'e.g. Asia/Kolkata. System default timezone.',
                ],
                'APP_LOCALE' => [
                    'label' => 'Locale', 'type' => 'string', 'rules' => 'nullable|string|max:12',
                    'help' => 'Default language code, e.g. en.',
                ],
                'DEMO_MODE' => [
                    'label' => 'Demo Mode', 'type' => 'bool', 'rules' => 'nullable|in:true,false',
                    'help' => 'Shows one-click demo login buttons on the login page.',
                ],
            ],
        ],

        // Database, Mail (SMTP), Payments and SMS/Social are intentionally NOT
        // managed here — they are configured in their dedicated Settings areas
        // (Settings, Payments/Gateways, Comms Wallet) to avoid two editors for
        // the same thing. Their .env keys still appear read-only under the
        // "Other" tab, so nothing is hidden. Database is deliberately excluded
        // so a bad edit here can never lock the app out of its own DB.

        'cache_queue' => [
            'label' => 'Cache & Queue',
            'icon' => 'fas fa-layer-group',
            'keys' => [
                'CACHE_STORE' => [
                    'label' => 'Cache Store', 'type' => 'select',
                    'options' => ['database', 'file', 'redis', 'array'],
                    'rules' => 'nullable|in:database,file,redis,array', 'danger' => true,
                    'help' => 'redis requires the phpredis extension or predis package.',
                ],
                'SESSION_DRIVER' => [
                    'label' => 'Session Driver', 'type' => 'select',
                    'options' => ['database', 'file', 'redis', 'cookie'],
                    'rules' => 'nullable|in:database,file,redis,cookie', 'danger' => true,
                ],
                'QUEUE_CONNECTION' => [
                    'label' => 'Queue Connection', 'type' => 'select',
                    'options' => ['database', 'redis', 'sync'],
                    'rules' => 'nullable|in:database,redis,sync', 'danger' => true,
                ],
                'QUEUE_WORKER_MODE' => [
                    'label' => 'Queue Worker Mode', 'type' => 'select',
                    'options' => ['scheduler', 'supervisor'],
                    'rules' => 'nullable|in:scheduler,supervisor',
                    'help' => 'scheduler = shared hosting; supervisor = VPS.',
                ],
            ],
        ],

        'redis' => [
            'label' => 'Redis',
            'icon' => 'fas fa-bolt',
            'test' => 'redis',
            'capability' => 'redis',
            'keys' => [
                'REDIS_CLIENT' => [
                    'label' => 'Client', 'type' => 'select', 'options' => ['phpredis', 'predis'],
                    'rules' => 'nullable|in:phpredis,predis',
                ],
                'REDIS_HOST' => ['label' => 'Host', 'type' => 'string', 'rules' => 'nullable|string|max:255'],
                'REDIS_PORT' => ['label' => 'Port', 'type' => 'int', 'rules' => 'nullable|integer'],
                'REDIS_PASSWORD' => ['label' => 'Password', 'type' => 'secret', 'secret' => true, 'rules' => 'nullable|string|max:255'],
            ],
        ],

        'cloud' => [
            'label' => 'Cloud Storage',
            'icon' => 'fas fa-cloud',
            'test' => 's3',
            'capability' => 'cloud_storage',
            'keys' => [
                'FILESYSTEM_DISK' => [
                    'label' => 'Default Disk', 'type' => 'select',
                    'options' => ['local', 'public'],
                    'rules' => 'nullable|in:local,public', 'danger' => true,
                    'help' => 'Laravel default disk for miscellaneous storage. Media cutover to cloud is NOT done here — use the Migration tab (it flips the public disk safely after a verified copy).',
                ],
                'PUBLIC_CLOUD_ENDPOINT' => [
                    'label' => 'Endpoint URL', 'type' => 'string', 'rules' => 'nullable|string|max:500',
                    'help' => 'AWS: leave blank (auto). Wasabi: https://s3.<region>.wasabisys.com',
                ],
                'PUBLIC_CLOUD_REGION' => [
                    'label' => 'Region', 'type' => 'string', 'rules' => 'nullable|string|max:64',
                    'help' => 'The bucket region, e.g. ap-south-1 (AWS) or us-east-1 (Wasabi).',
                ],
                'PUBLIC_CLOUD_BUCKET' => ['label' => 'Bucket Name', 'type' => 'string', 'rules' => 'nullable|string|max:255'],
                'PUBLIC_CLOUD_KEY' => ['label' => 'Access Key ID', 'type' => 'string', 'rules' => 'nullable|string|max:255'],
                'PUBLIC_CLOUD_SECRET' => ['label' => 'Secret Access Key', 'type' => 'secret', 'secret' => true, 'rules' => 'nullable|string|max:255'],
                'PUBLIC_CLOUD_URL' => [
                    'label' => 'Public Base URL (CDN)', 'type' => 'string', 'rules' => 'nullable|string|max:500',
                    'help' => 'Public URL objects are served from (custom domain or bucket public URL). Required so image links work after cutover.',
                ],
                'PUBLIC_CLOUD_PATH_STYLE' => [
                    'label' => 'Use Path-Style Endpoint', 'type' => 'bool', 'rules' => 'nullable|in:true,false',
                    'help' => 'ON for R2 and Wasabi. OFF for AWS S3.',
                ],
            ],
        ],

        'logging' => [
            'label' => 'Logging',
            'icon' => 'fas fa-file-alt',
            'keys' => [
                'LOG_CHANNEL' => [
                    // "none" = logging fully OFF (config/logging.php). It is NOT
                    // called "null" on purpose — env() turns the string "null"
                    // into PHP null and the app then dies with "Log [] is not
                    // defined." on every request.
                    'label' => 'Channel', 'type' => 'select', 'options' => ['stack', 'daily', 'single', 'none'],
                    'rules' => 'nullable|in:stack,daily,single,none',
                    'help' => '"stack" is the normal setting. "none" switches logging OFF completely — '
                        . 'no log files, and the Log Explorer, error digest and any later debugging go blind. '
                        . 'To just cut noise, leave this on "stack" and raise the Level below instead.',
                ],
                'LOG_LEVEL' => [
                    'label' => 'Level', 'type' => 'select',
                    'options' => ['debug', 'info', 'notice', 'warning', 'error', 'critical', 'emergency'],
                    'rules' => 'nullable|string|max:16',
                    'help' => 'Use "warning" in production to cut log noise, or "error" for errors only. '
                        . '"emergency" is near-silent while still keeping fatal problems on record.',
                ],
                'LOG_DAILY_DAYS' => ['label' => 'Retention (days)', 'type' => 'int', 'rules' => 'nullable|integer|min:1|max:365'],
            ],
        ],

    ],
];
