<?php

/*
|--------------------------------------------------------------------------
| App Distribution — App Registry
|--------------------------------------------------------------------------
|
| Single source of truth for the distributable apps managed on the superadmin
| App Distribution page and shown in the "Get the Apps" drawer / parent portal.
|
| Per app:
|   'label'      — display name (per-school branding may override at render time)
|   'icon'       — FontAwesome class for the card
|   'blurb'      — one-line description shown under the name
|   'platforms'  — which artifact types can be uploaded:
|                    'android_apk' (.apk) and/or 'windows_exe' (.exe/.msi)
|   'stores'     — which store-link fields to offer: 'play' and/or 'appstore'
|   'audiences'  — which audiences MAY be offered this app (the superadmin
|                  narrows per app via Setting appdist_{key}_audiences):
|                    school_admin | staff | parent
|
| Setting keys used per app (managed by AppDistributionController):
|   appdist_{key}_enabled       '0' | '1'
|   appdist_{key}_play_url      Play Store URL
|   appdist_{key}_appstore_url  App Store URL
|   appdist_{key}_audiences     CSV of audiences, e.g. "school_admin,staff"
|
*/

return [

    // Hard cap for uploaded binaries (bytes). 500 MB.
    'max_file_bytes' => 500 * 1024 * 1024,

    // Allowed upload extensions per platform.
    'extensions' => [
        'android_apk' => ['apk'],
        'windows_exe' => ['exe', 'msi'],
    ],

    'apps' => [

        'parent' => [
            'label'     => 'Parent App',
            'icon'      => 'fas fa-user-friends',
            'blurb'     => 'Fees, attendance, homework, exams and school updates for parents & students.',
            'platforms' => ['android_apk'],
            'stores'    => ['play', 'appstore'],
            'audiences' => ['school_admin', 'staff', 'parent'],
        ],

        'staff' => [
            'label'     => 'Staff App',
            'icon'      => 'fas fa-chalkboard-teacher',
            'blurb'     => 'Attendance, classes, marks entry and school workflows for teachers & staff.',
            'platforms' => ['android_apk'],
            'stores'    => ['play', 'appstore'],
            'audiences' => ['school_admin', 'staff'],
        ],

        'driver' => [
            'label'     => 'Driver App',
            'icon'      => 'fas fa-bus',
            'blurb'     => 'Route tracking and trip management for transport drivers.',
            'platforms' => ['android_apk'],
            'stores'    => ['play'],
            'audiences' => ['school_admin', 'staff'],
        ],

        'zk_sync_agent' => [
            'label'     => 'ZK Sync Agent (Windows)',
            'icon'      => 'fas fa-fingerprint',
            'blurb'     => 'Windows desktop agent that syncs ZKTeco biometric attendance devices.',
            'platforms' => ['windows_exe'],
            'stores'    => [],
            'audiences' => ['school_admin'],
        ],

        'camera_agent' => [
            'label'     => 'IP Camera Agent (Windows)',
            'icon'      => 'fas fa-video',
            'blurb'     => 'On-premise agent for AI face-recognition attendance from IP cameras.',
            'platforms' => ['windows_exe'],
            'stores'    => [],
            'audiences' => ['school_admin'],
        ],

    ],

];
