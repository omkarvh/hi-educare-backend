<?php

return [
    /*
    |--------------------------------------------------------------------------
    | PDF / screenshot engine
    |--------------------------------------------------------------------------
    |
    | 'chrome'      — chrome-php/chrome. Drives Chrome directly over the DevTools
    |                 Protocol from PHP. No Node.js, no npm, no Puppeteer.
    | 'browsershot' — the legacy Spatie Browsershot path (PHP → node → puppeteer
    |                 → Chrome). Kept as a one-line rollback for any deployment
    |                 where the new driver misbehaves.
    |
    | Both produce identical output — verified byte-for-byte on the page content
    | stream, see docs/pdf-engine-chrome-php-migration-plan.md §Phase 0.
    |
    */

    'driver' => env('PDF_DRIVER', 'chrome'),

    'chrome' => [
        /*
         | Path to a Chrome / Chromium / chrome-headless-shell binary.
         |
         | Falls back to the legacy BROWSERSHOT_CHROME_PATH so servers that were
         | provisioned with the old setup guide keep working without an .env edit.
         | Left null, chrome-php auto-discovers a system Chrome.
         */
        'binary' => env('PDF_CHROME_PATH', env('BROWSERSHOT_CHROME_PATH')) ?: null,

        /*
         | 'launch'     — spawn Chrome per render, close it after. Safest, and
         |                the default.
         | 'persistent' — keep ONE Chrome alive across renders and just open a
         |                new tab each time. Measured ~2.8x faster, because the
         |                per-render cost stops being "boot a browser".
         |
         | Persistent mode trades isolation for speed: a crashed or wedged
         | browser affects every later render until it is recycled, and the
         | process outlives the PHP request that started it. The recycling
         | budget below bounds that. Use `php artisan pdf:chrome --status` and
         | `--stop` to inspect or shut it down.
         */
        'mode' => env('PDF_CHROME_MODE', 'launch'),

        'persistent' => [
            // Recycle the browser after this many renders, or this many seconds
            // since launch, whichever comes first. Chrome's memory creeps with
            // long-lived use, so an unbounded browser is not an option.
            'max_renders'  => (int) env('PDF_CHROME_MAX_RENDERS', 200),
            'max_lifetime' => (int) env('PDF_CHROME_MAX_LIFETIME', 3600),

            /*
             | A FIXED profile directory, deliberately not a temp one.
             |
             | chrome-php only registers its temp-dir cleanup via a shutdown
             | hook, and keepAlive skips that hook — so a per-launch temp
             | profile would leak a directory every recycle, with nothing left
             | alive to clean it. One stable directory gets reused instead.
             */
            'user_data_dir' => env('PDF_CHROME_USER_DATA_DIR', storage_path('app/chrome-profile')),
        ],

        // Required as root and in most containers.
        'no_sandbox' => (bool) env('PDF_CHROME_NO_SANDBOX', true),

        'startup_timeout' => (int) env('PDF_CHROME_STARTUP_TIMEOUT', 30),

        /*
         | HTML larger than this is written to a temp file and loaded over file://
         | rather than pushed through the CDP websocket as one setHtml message.
         | Imposed ID-card sheets with base64-inlined photos run to tens of MB.
         */
        'inline_html_limit' => (int) env('PDF_INLINE_HTML_LIMIT', 2 * 1024 * 1024),

        // Extra CLI flags, e.g. '--disable-dev-shm-usage' on small containers.
        'flags' => array_values(array_filter(
            explode(',', (string) env('PDF_CHROME_FLAGS', ''))
        )),

        /*
         | Environment variables forwarded to the Chrome child process.
         |
         | Chrome is NOT given Symfony's default environment. Process::getDefaultEnv()
         | intersects getenv() with $_SERVER and merges $_ENV on top, so once
         | Laravel's Dotenv has filled $_ENV the child can end up with only the
         | .env keys and no real system variables. Measured under `artisan serve`
         | on Windows: no SystemRoot, no PATH, no TEMP — Chrome then fails Winsock
         | init (WSA 10106) and reports only "Cannot start http server for devtools".
         | The Linux equivalent is a php-fpm pool with a trimmed env leaving Chrome
         | without HOME, so it cannot write its profile.
         |
         | Only variables that actually exist are forwarded; nothing is invented.
         | Windows needs SystemRoot, windir, TEMP and COMSPEC; Linux needs HOME
         | and PATH, and usually the XDG_ vars plus LD_LIBRARY_PATH.
         */
        'env_passthrough' => array_values(array_filter(array_map('trim', explode(',',
            (string) env('PDF_CHROME_ENV_PASSTHROUGH',
                // POSIX
                'PATH,HOME,USER,LANG,LC_ALL,TMPDIR,SHELL,LD_LIBRARY_PATH,'
                .'DISPLAY,XDG_RUNTIME_DIR,XDG_CONFIG_HOME,XDG_CACHE_HOME,'
                // Windows
                .'SystemRoot,windir,SystemDrive,COMSPEC,TEMP,TMP,PATHEXT,'
                .'USERPROFILE,LOCALAPPDATA,APPDATA,PROGRAMFILES,'
                .'NUMBER_OF_PROCESSORS,PROCESSOR_ARCHITECTURE,'
                // Chrome's own
                .'CHROME_DEVEL_SANDBOX,CHROME_LOG_FILE'
            )
        )))),
    ],
];
