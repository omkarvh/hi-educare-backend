<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Default Filesystem Disk
    |--------------------------------------------------------------------------
    |
    | Here you may specify the default filesystem disk that should be used
    | by the framework. The "local" disk, as well as a variety of cloud
    | based disks are available to your application for file storage.
    |
    */

    'default' => env('FILESYSTEM_DISK', 'local'),

    /*
    |--------------------------------------------------------------------------
    | Filesystem Disks
    |--------------------------------------------------------------------------
    |
    | Below you may configure as many filesystem disks as necessary, and you
    | may even configure multiple disks for the same driver. Examples for
    | most supported storage drivers are configured here for reference.
    |
    | Supported drivers: "local", "ftp", "sftp", "s3"
    |
    */

    'disks' => [

        'local' => [
            'driver' => 'local',
            'root' => storage_path('app/private'),
            'serve' => true,
            'throw' => false,
            'report' => false,
        ],

        // The public media disk is switchable. The whole app reads/writes via
        // Storage::disk('public') (and App\Support\Media::url resolves against
        // it), so flipping PUBLIC_DISK_CLOUD=true — which the Infrastructure
        // Center cutover does after a verified migration — moves every upload
        // and every media URL to the cloud bucket at once, with a rollback that
        // is just flipping it back to false (local files are kept).
        'public' => env('PUBLIC_DISK_CLOUD', false) ? [
            'driver' => 's3',
            'key' => env('PUBLIC_CLOUD_KEY'),
            'secret' => env('PUBLIC_CLOUD_SECRET'),
            'region' => env('PUBLIC_CLOUD_REGION'),
            'bucket' => env('PUBLIC_CLOUD_BUCKET'),
            // Public base URL / CDN domain — REQUIRED so media links resolve to
            // a publicly reachable host (R2 public/custom domain, Wasabi/S3
            // bucket public URL). Without it, links point at the private API
            // endpoint and 403.
            'url' => env('PUBLIC_CLOUD_URL'),
            'endpoint' => env('PUBLIC_CLOUD_ENDPOINT'),
            'use_path_style_endpoint' => env('PUBLIC_CLOUD_PATH_STYLE', true),
            // No 'visibility' on purpose: setting it makes Flysystem send an
            // x-amz-acl header, which R2 (no ACL support) and modern S3 buckets
            // (bucket-owner-enforced) reject. Make the BUCKET public instead.
            'throw' => false,
            'report' => false,
        ] : [
            'driver' => 'local',
            'root' => storage_path('app/public'),
            'url' => env('APP_URL').'/storage',
            'visibility' => 'public',
            'throw' => false,
            'report' => false,
        ],

        // The private media disk — the "storage/app/private" side of the
        // public/private split (see config/media.php). PII (documents,
        // marksheets, admission papers, homework submissions) is written here
        // instead of the web-reachable public disk, and served only via a
        // short-lived signed URL:
        //   - local  : storage/app/private (NOT symlinked → no direct URL)
        //   - cloud  : the bucket's `private/` prefix, no public `url` set, so
        //              every link is a presigned temporaryUrl() with a TTL.
        // It has its OWN cutover flag (PRIVATE_DISK_CLOUD), separate from the
        // public disk's PUBLIC_DISK_CLOUD, so the public media can move to the
        // bucket without stranding private files that haven't been migrated yet
        // — private cutover happens only after its own verified migration.
        // Note the local root matches the built-in `local` disk, so any legacy
        // file already stored there (e.g. default-disk storeAs) is still found.
        'media_private' => env('PRIVATE_DISK_CLOUD', false) ? [
            'driver' => 's3',
            'key' => env('PUBLIC_CLOUD_KEY'),
            'secret' => env('PUBLIC_CLOUD_SECRET'),
            'region' => env('PUBLIC_CLOUD_REGION'),
            'bucket' => env('PUBLIC_CLOUD_BUCKET'),
            'root' => 'private',
            // No 'url' on purpose: a missing public URL forces every access
            // through temporaryUrl() (presigned, short-lived) — the whole point
            // of the private disk. No 'visibility' either (ACL header breaks R2
            // and modern AWS); the bucket must keep `private/` non-public.
            'endpoint' => env('PUBLIC_CLOUD_ENDPOINT'),
            'use_path_style_endpoint' => env('PUBLIC_CLOUD_PATH_STYLE', true),
            'throw' => false,
            'report' => false,
        ] : [
            'driver' => 'local',
            'root' => storage_path('app/private'),
            'serve' => true,
            'throw' => false,
            'report' => false,
        ],

        // Cloud staging target for the PRIVATE prefix, mirroring public_cloud.
        // The migration engine copies private media here and verifies it before
        // the media_private disk is cut over to the bucket.
        'cloud_private' => [
            'driver' => 's3',
            'key' => env('PUBLIC_CLOUD_KEY'),
            'secret' => env('PUBLIC_CLOUD_SECRET'),
            'region' => env('PUBLIC_CLOUD_REGION'),
            'bucket' => env('PUBLIC_CLOUD_BUCKET'),
            'root' => 'private',
            // No 'url' — presigned access only. See media_private note above.
            'endpoint' => env('PUBLIC_CLOUD_ENDPOINT'),
            'use_path_style_endpoint' => env('PUBLIC_CLOUD_PATH_STYLE', true),
            'throw' => false,
            'report' => false,
        ],

        's3' => [
            'driver' => 's3',
            'key' => env('AWS_ACCESS_KEY_ID'),
            'secret' => env('AWS_SECRET_ACCESS_KEY'),
            'region' => env('AWS_DEFAULT_REGION'),
            'bucket' => env('AWS_BUCKET'),
            'url' => env('AWS_URL'),
            'endpoint' => env('AWS_ENDPOINT'),
            'use_path_style_endpoint' => env('AWS_USE_PATH_STYLE_ENDPOINT', false),
            'throw' => false,
            'report' => false,
        ],

        // Cloud staging target for the Infrastructure Center. S3-compatible:
        // one driver serves AWS S3, Cloudflare R2, and Wasabi — only the
        // endpoint / region / path-style differ (set via the bucket wizard).
        // Media is copied here and verified BEFORE the public disk is cut over,
        // so the live site keeps serving locally during a migration.
        'public_cloud' => [
            'driver' => 's3',
            'key' => env('PUBLIC_CLOUD_KEY'),
            'secret' => env('PUBLIC_CLOUD_SECRET'),
            'region' => env('PUBLIC_CLOUD_REGION'),
            'bucket' => env('PUBLIC_CLOUD_BUCKET'),
            'url' => env('PUBLIC_CLOUD_URL'),
            'endpoint' => env('PUBLIC_CLOUD_ENDPOINT'),
            'use_path_style_endpoint' => env('PUBLIC_CLOUD_PATH_STYLE', true),
            // No 'visibility' — see the public disk note above (ACL header
            // breaks R2 and modern AWS). Bucket must be made public separately.
            'throw' => false,
            'report' => false,
        ],

        // ADD THIS NEW DISK FOR OUR BACKUPS
        'backups' => [
            'driver' => 'local',
            'root' => storage_path('app/backups'), // The folder where backups will be stored
            'throw' => false,
        ],


    ],

    /*
    |--------------------------------------------------------------------------
    | Symbolic Links
    |--------------------------------------------------------------------------
    |
    | Here you may configure the symbolic links that will be created when the
    | `storage:link` Artisan command is executed. The array keys should be
    | the locations of the links and the values should be their targets.
    |
    */

    'links' => [
        public_path('storage') => storage_path('app/public'),
    ],

];
