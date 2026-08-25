<?php

return [

    /*
    |--------------------------------------------------------------------------
    | NSFW / Content-Safety configuration
    |--------------------------------------------------------------------------
    |
    | The whole module is OFF until the `nsfw_enabled` setting is turned on in
    | Superadmin → Settings. This file only tunes HOW it scans, not whether.
    |
    */

    // Probability threshold (0..1) at/above which an image is treated as unsafe.
    // Lower = stricter (more false positives). 0.70 is a sane default.
    'threshold' => (float) env('NSFW_THRESHOLD', 0.70),

    // What to do when an image crosses the threshold:
    //   'quarantine' → move it off the public disk immediately, then review
    //   'flag_only'  → mark it flagged but leave the file in place for review
    'action_on_flag' => env('NSFW_ACTION_ON_FLAG', 'quarantine'),

    // Max images processed per sweep / scan batch tick (keeps any cron run cheap).
    'batch_size' => (int) env('NSFW_BATCH_SIZE', 200),

    // Image extensions we scan. Everything else on the watched paths is ignored.
    'extensions' => ['jpg', 'jpeg', 'png', 'webp', 'gif', 'bmp'],

    // The private disk quarantined files are moved to (not web-reachable).
    'quarantine_disk' => 'media_private',
    'quarantine_dir'  => 'nsfw-quarantine',

    // PUBLIC-disk directories the sweep watches for new images. Discovery walks
    // these (recursively) and enqueues any image not already in nsfw_scans — so
    // NO upload form needs editing. Add a path here to extend coverage.
    'watch_paths' => [
        'student-photos',
        'staff-photos',
        'gallery',
        'engagement',
        'website',
        'school-website',
        'card-assets',
        'testimonials',
        'facilities',
        'hero-slides',
    ],

];
