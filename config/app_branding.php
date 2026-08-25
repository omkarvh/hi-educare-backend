<?php

/*
|--------------------------------------------------------------------------
| Mobile App Branding — Per-App Registry
|--------------------------------------------------------------------------
|
| Single source of truth for the per-app white-label layer. Drives the
| /api/v1/branding resolution, the settings keys that are read/written, the
| superadmin + school branding UIs and the previews. Adding a fourth app is
| one entry here — no service, controller or blade change.
|
| App keys deliberately match config/app_distribution.php and
| FcmService::appForUser() so one vocabulary describes an app everywhere.
|
| Per app:
|   'label'    — display name in the admin UI
|   'icon'     — FontAwesome 5 class (the panel ships FA 5.15.4; FA6-only
|                names render as invisible boxes)
|   'tokens'   — the colour tokens this app ACTUALLY consumes. The UI shows
|                only these; the API payload always carries the full set so
|                the Dart models keep their completeness contract.
|   'surface'  — 'light' | 'dark'; which background the contrast hint checks
|                the app's colours against.
|   'preview'  — preview mock to render in the admin UI.
|   'defaults' — this app's shipped values, mirroring its Dart
|                `Branding.fallback()`. Used as the per-app hard-default layer.
|   'note'     — optional caveat shown above the app's fields.
|
| Settings keys used per app (see BrandingService):
|   brand_{key}_enabled     '0' | '1'  (missing = enabled)
|   brand_{key}_app_name    string(40)
|   brand_{key}_app_logo    storage path (public disk)
|   brand_{key}_primary|_secondary|_tertiary|_accent   #RRGGBB
|
| Per-school equivalents live in schools.branding['apps'][{key}].
|
*/

return [

    'apps' => [

        'parent' => [
            'label'    => 'Parent & Student App',
            'icon'     => 'fas fa-user-friends',
            'tokens'   => ['primary', 'secondary', 'tertiary'],
            'surface'  => 'light',
            'preview'  => 'parent',
            'note'     => 'The Parent app does not use the accent colour.',
            'defaults' => [
                'primary'   => '#1A365D',
                'secondary' => '#9B2C2C',
                'tertiary'  => '#D4AF37',
            ],
        ],

        'staff' => [
            'label'    => 'Staff App',
            'icon'     => 'fas fa-chalkboard-teacher',
            'tokens'   => ['primary', 'secondary', 'tertiary', 'accent'],
            'surface'  => 'light',
            'preview'  => 'staff',
            'defaults' => [
                'primary'   => '#1A365D',
                'secondary' => '#9B2C2C',
                'tertiary'  => '#D4AF37',
                'accent'    => '#F37021',
            ],
        ],

        'driver' => [
            'label'    => 'Driver App',
            'icon'     => 'fas fa-bus',
            'tokens'   => ['accent'],
            'surface'  => 'dark',
            'preview'  => 'driver',
            'note'     => 'The Driver app uses a fixed dark navy theme. Only the action colour is configurable.',
            'defaults' => [
                // The teal the driver app ships with. Seeded as an explicit
                // platform overlay by 2026_08_02_000001_seed_driver_brand_accent
                // so enabling dynamic branding never repaints the fleet orange.
                'accent' => '#00C9A7',
            ],
        ],

    ],

];
