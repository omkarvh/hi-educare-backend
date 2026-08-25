<?php

use Monolog\Handler\NullHandler;
use Monolog\Handler\StreamHandler;
use Monolog\Handler\SyslogUdpHandler;
use Monolog\Processor\PsrLogMessageProcessor;

return [

    /*
    |--------------------------------------------------------------------------
    | Default Log Channel
    |--------------------------------------------------------------------------
    |
    | This option defines the default log channel that is utilized to write
    | messages to your logs. The value provided here should match one of
    | the channels present in the list of "channels" configured below.
    |
    */

    'default' => env('LOG_CHANNEL', 'stack'),

    /*
    |--------------------------------------------------------------------------
    | Deprecations Log Channel
    |--------------------------------------------------------------------------
    |
    | This option controls the log channel that should be used to log warnings
    | regarding deprecated PHP and library features. This allows you to get
    | your application ready for upcoming major versions of dependencies.
    |
    */

    'deprecations' => [
        'channel' => env('LOG_DEPRECATIONS_CHANNEL', 'null'),
        'trace' => env('LOG_DEPRECATIONS_TRACE', false),
    ],

    /*
    |--------------------------------------------------------------------------
    | Log Channels
    |--------------------------------------------------------------------------
    |
    | Here you may configure the log channels for your application. Laravel
    | utilizes the Monolog PHP logging library, which includes a variety
    | of powerful log handlers and formatters that you're free to use.
    |
    | Available drivers: "single", "daily", "slack", "syslog",
    |                    "errorlog", "monolog", "custom", "stack"
    |
    */

    'channels' => [

        /*
        | WHY THIS CHANNEL IS BUILT THE WAY IT IS
        |
        | The daily driver creates a NEW file every midnight (laravel-Y-m-d.log)
        | and whichever OS user touches it first owns it. On a typical panel
        | (aaPanel / cPanel / Plesk) two different users write logs:
        |
        |   * php-fpm  → "www" / "www-data" / the cPanel account user
        |   * cron + your own SSH `php artisan …` → very often root
        |
        | If root's cron creates tomorrow's file at 00:00 with the usual 0644
        | root:root, php-fpm cannot append to it and EVERY page 500s with
        | "The stream or file … could not be opened in append mode". chmod-ing
        | today's file fixes today only — tomorrow a brand new file is created
        | and the whole thing repeats. That is why this keeps coming back no
        | matter how carefully the permissions were set.
        |
        | Three defences, all of which must stay:
        |
        |   1. 'permission' => 0664 below — Monolog chmods the file it creates,
        |      so a root-created file is group-writable for php-fpm (and umask
        |      cannot strip it, the chmod is explicit).
        |   2. 'ignore_exceptions' => true — an unwritable log file is an
        |      INFRASTRUCTURE fault; it must never take the application down.
        |      Monolog wraps the handlers in a WhatFailureGroupHandler so a
        |      failed write is swallowed instead of bubbling into a 500.
        |   3. the 'fallback' channel — because (2) swallows failures silently,
        |      warnings and errors are ALSO sent to the PHP/web-server error
        |      log, which the running process can always write to. So nothing
        |      important is ever lost, even while the file is broken.
        |
        | `php artisan logs:repair` (scheduled hourly) heals the file itself.
        */
        'stack' => [
            'driver' => 'stack',
            // The fallback channel is appended, not configured via LOG_STACK,
            // so an existing .env that says `LOG_STACK=daily` still gets it.
            'channels' => array_values(array_unique(array_filter(array_merge(
                array_map('trim', explode(',', (string) env('LOG_STACK', 'daily'))),
                env('LOG_FALLBACK_ENABLED', true) ? ['fallback'] : []
            )))),
            // MUST stay true — see the note above. Setting this back to false
            // reintroduces "site is down because it could not write a log file".
            'ignore_exceptions' => true,
        ],

        'single' => [
            'driver' => 'single',
            'path' => storage_path('logs/laravel.log'),
            'level' => env('LOG_LEVEL', 'debug'),
            'replace_placeholders' => true,
            // Group-writable so php-fpm and root/cron can share the same file.
            'permission' => 0664,
        ],

        'daily' => [
            'driver' => 'daily',
            'path' => storage_path('logs/laravel.log'),
            'level' => env('LOG_LEVEL', 'debug'),
            'days' => env('LOG_DAILY_DAYS', 14),
            'replace_placeholders' => true,
            // Applied to every NEW rotated file, which is the whole problem.
            'permission' => 0664,
        ],

        /*
        | Crash-proof safety net. ErrorLogHandler writes through PHP's own
        | error_log(), so it needs no file of its own and cannot fail on
        | permissions. Default level is "error" — this exists to make sure real
        | problems stay visible while the log FILE is broken, not to duplicate
        | debug noise.
        */
        'fallback' => [
            'driver' => 'errorlog',
            'level' => env('LOG_FALLBACK_LEVEL', 'error'),
            'replace_placeholders' => true,
        ],

        'slack' => [
            'driver' => 'slack',
            'url' => env('LOG_SLACK_WEBHOOK_URL'),
            'username' => env('LOG_SLACK_USERNAME', 'Laravel Log'),
            'emoji' => env('LOG_SLACK_EMOJI', ':boom:'),
            'level' => env('LOG_LEVEL', 'critical'),
            'replace_placeholders' => true,
        ],

        'papertrail' => [
            'driver' => 'monolog',
            'level' => env('LOG_LEVEL', 'debug'),
            'handler' => env('LOG_PAPERTRAIL_HANDLER', SyslogUdpHandler::class),
            'handler_with' => [
                'host' => env('PAPERTRAIL_URL'),
                'port' => env('PAPERTRAIL_PORT'),
                'connectionString' => 'tls://'.env('PAPERTRAIL_URL').':'.env('PAPERTRAIL_PORT'),
            ],
            'processors' => [PsrLogMessageProcessor::class],
        ],

        'stderr' => [
            'driver' => 'monolog',
            'level' => env('LOG_LEVEL', 'debug'),
            'handler' => StreamHandler::class,
            'handler_with' => [
                'stream' => 'php://stderr',
            ],
            'formatter' => env('LOG_STDERR_FORMATTER'),
            'processors' => [PsrLogMessageProcessor::class],
        ],

        'syslog' => [
            'driver' => 'syslog',
            'level' => env('LOG_LEVEL', 'debug'),
            'facility' => env('LOG_SYSLOG_FACILITY', LOG_USER),
            'replace_placeholders' => true,
        ],

        'errorlog' => [
            'driver' => 'errorlog',
            'level' => env('LOG_LEVEL', 'debug'),
            'replace_placeholders' => true,
        ],

        'null' => [
            'driver' => 'monolog',
            'handler' => NullHandler::class,
        ],

        /*
        | Logging completely OFF. Set LOG_CHANNEL=none (Superadmin → Server
        | Settings → Logging → Channel → "Off").
        |
        | Deliberately named "none" and NOT "null": Laravel's env() converts the
        | literal string "null" into PHP null, so LOG_CHANNEL=null resolves the
        | default channel to null and every request dies with
        | "Log [] is not defined." — the opposite of turning logging off.
        |
        | Nothing is written anywhere while this is active: no log files, and
        | the Server Health log explorer, the Telegram error digest and any
        | after-the-fact debugging all go blind. Prefer LOG_LEVEL=error unless
        | logs genuinely have to be silenced (e.g. a disk-full emergency).
        */
        'none' => [
            'driver' => 'monolog',
            'handler' => NullHandler::class,
        ],

        // Used only if the log manager itself cannot build a channel. Laravel
        // hardcodes this StreamHandler and ignores a 'permission' key here, so
        // this file is kept writable by `logs:repair` instead.
        'emergency' => [
            'path' => storage_path('logs/laravel.log'),
        ],

    ],

];
