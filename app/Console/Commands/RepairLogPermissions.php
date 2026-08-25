<?php

declare(strict_types=1);

namespace App\Console\Commands;

use Illuminate\Console\Command;

/**
 * Heals the recurring "The stream or file …/laravel-Y-m-d.log could not be
 * opened in append mode: Permission denied" fatal.
 *
 * ROOT CAUSE
 * ----------
 * The `daily` log driver creates a brand new file every midnight. Whichever OS
 * user writes first owns it — and on a normal panel install two different users
 * write logs: php-fpm (www / www-data / the hosting account) and root (cron and
 * your own SSH `php artisan …`). A root-created file lands as 0644 root:root and
 * php-fpm can no longer append, so every request 500s. Fixing today's file by
 * hand changes nothing: at 00:00 a NEW file is created and it breaks again.
 *
 * WHAT THIS DOES
 * --------------
 * Runs hourly (see routes/console.php) and, for today's + tomorrow's log file:
 *   - creates it if missing, so the file exists before anyone else can create
 *     it badly (a file created by php-fpm is always writable by root);
 *   - chmods it to 0664 so both users can append;
 *   - aligns its group with the storage/logs directory group where possible,
 *     which is what actually lets the *other* user in.
 *
 * Whatever this cannot fix is not fatal any more either: config/logging.php sets
 * `ignore_exceptions => true` on the stack, so a failed log write is swallowed
 * instead of becoming a 500, and the `fallback` channel keeps errors visible in
 * the PHP error log.
 *
 * Safe to run repeatedly, as any user, on any platform.
 */
class RepairLogPermissions extends Command
{
    protected $signature = 'logs:repair
                            {--all : Also fix every existing rotated laravel-*.log, not just today and tomorrow}';

    protected $description = 'Keep the Laravel log files writable by both php-fpm and cron/root (prevents the recurring "Permission denied" 500)';

    /** Mode new/repaired log files get: owner rw, group rw, others r. */
    private const FILE_MODE = 0664;

    /** Mode the logs directory gets when it has to be created. */
    private const DIR_MODE = 0775;

    public function handle(): int
    {
        $dir = storage_path('logs');

        if (! is_dir($dir) && ! @mkdir($dir, self::DIR_MODE, true) && ! is_dir($dir)) {
            $this->error("Cannot create the log directory: {$dir}");

            return self::FAILURE;
        }

        // chmod/chgrp are POSIX concepts. On Windows the whole failure mode
        // does not exist, so make sure the folder is there and stop.
        if (PHP_OS_FAMILY === 'Windows') {
            $this->info('Windows host — POSIX permissions do not apply. Log directory verified.');

            return self::SUCCESS;
        }

        $created = $fixed = $skipped = 0;

        foreach ($this->targetFiles($dir) as $path) {
            if (! file_exists($path)) {
                // Pre-creating as the CURRENT user is the real cure: if the web
                // user gets there first, root can still append (root ignores
                // permissions); if root gets there first, the chmod below opens
                // it up for the web user.
                if (@touch($path) === false) {
                    $this->warn("Could not create: {$path}");
                    $skipped++;
                    continue;
                }
                $created++;
            }

            $repaired = $this->normalise($path, $dir);
            if ($repaired === null) {
                $skipped++;
            } elseif ($repaired) {
                $fixed++;
            }
        }

        $this->info("Log permissions checked. Created: {$created}, repaired: {$fixed}, could not touch: {$skipped}.");

        if ($skipped > 0) {
            // Not a command failure — the app survives this now. It just means a
            // human still has to run the one-time server fix (see the guide).
            $this->warn('Some files are owned by another user and could not be changed by '
                . (function_exists('posix_geteuid') ? $this->userName((int) posix_geteuid()) : 'the current user')
                . '. Run the one-time server fix in docs/LOG_PERMISSIONS_FIX.md.');
        }

        return self::SUCCESS;
    }

    /**
     * Today's and tomorrow's rotated file names (crossing midnight is exactly
     * when this breaks), plus the plain laravel.log used by the `single` and
     * `emergency` channels.
     *
     * @return list<string>
     */
    private function targetFiles(string $dir): array
    {
        // Derive from the configured path so a customised 'path' still works.
        $configured = (string) config('logging.channels.daily.path', $dir . '/laravel.log');
        $ext = pathinfo($configured, PATHINFO_EXTENSION) ?: 'log';
        $stem = pathinfo($configured, PATHINFO_FILENAME);
        $base = dirname($configured);

        $files = [
            $configured,
            // Monolog's RotatingFileHandler default: {filename}-{Y-m-d}.{ext}
            $base . '/' . $stem . '-' . now()->format('Y-m-d') . '.' . $ext,
            $base . '/' . $stem . '-' . now()->addDay()->format('Y-m-d') . '.' . $ext,
        ];

        if ($this->option('all')) {
            $files = array_merge($files, glob($base . '/' . $stem . '-*.' . $ext) ?: []);
        }

        return array_values(array_unique($files));
    }

    /**
     * Make one file group-writable and group-aligned with its directory.
     *
     * @return bool|null true = changed, false = already fine, null = not ours to change
     */
    private function normalise(string $path, string $dir): ?bool
    {
        $changed = false;

        // A file already at 0664 needs no chmod; only a REQUIRED change that
        // fails means a human still has to intervene.
        if ((@fileperms($path) & 0777) !== self::FILE_MODE) {
            if (! @chmod($path, self::FILE_MODE)) {
                return null;
            }
            $changed = true;
        }

        // The chmod above only helps if the OTHER user is in the file's group.
        // Inheriting the directory's group is what makes that true. Only root
        // (or the owner, for groups it belongs to) may do this, so a failure
        // here is expected and harmless on locked-down shared hosts.
        if (function_exists('chgrp')) {
            $dirGroup = @filegroup($dir);
            if ($dirGroup !== false && @filegroup($path) !== $dirGroup) {
                @chgrp($path, $dirGroup);
            }
        }

        return $changed;
    }

    private function userName(int $uid): string
    {
        $info = function_exists('posix_getpwuid') ? @posix_getpwuid($uid) : null;

        return is_array($info) ? ('"' . $info['name'] . '"') : ('uid ' . $uid);
    }
}
