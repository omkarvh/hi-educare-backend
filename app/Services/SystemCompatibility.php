<?php

declare(strict_types=1);

namespace App\Services;

/**
 * Evaluates the hosting environment against config/system_requirements.php
 * and produces the Compatibility Matrix rows for the System Health Center.
 *
 * Every row is plain-language: what was checked, what we found, and what
 * the customer should tell their hosting provider — so a failed row is a
 * self-service fix instead of a support ticket.
 */
class SystemCompatibility
{
    /**
     * Lightweight runtime capability probe used to gate optional features so a
     * missing package/extension shows a friendly "not installed on this server"
     * card instead of letting the next request 500.
     */
    public static function supports(string $capability): bool
    {
        return match ($capability) {
            // Cloud storage (S3 / R2 / Wasabi) needs the flysystem S3 adapter.
            'cloud_storage' => class_exists(\League\Flysystem\AwsS3V3\AwsS3V3Adapter::class),
            // Redis cache/session/queue needs phpredis OR the predis package.
            'redis' => extension_loaded('redis') || class_exists(\Predis\Client::class),
            default => false,
        };
    }

    /**
     * @return array{rows: list<array<string, string>>, summary: array{pass: int, warn: int, fail: int}}
     */
    public function evaluate(): array
    {
        $rows = [];

        $this->checkPhpVersion($rows);
        $this->checkExtensions($rows);
        $this->checkFunctions($rows);
        $this->checkWritablePaths($rows);
        $this->checkLogFileWritable($rows);
        $this->checkIniValues($rows);
        $this->checkHttps($rows);
        $this->checkStorageLink($rows);

        $summary = ['pass' => 0, 'warn' => 0, 'fail' => 0];
        foreach ($rows as $row) {
            $summary[$row['status']]++;
        }

        return ['rows' => $rows, 'summary' => $summary];
    }

    /**
     * @param list<array<string, string>> $rows
     */
    private function checkPhpVersion(array &$rows): void
    {
        $min = (string) config('system_requirements.php.min_version', '8.3.0');
        $testedUpTo = (string) config('system_requirements.php.tested_up_to', '');
        $unsupportedFrom = (string) config('system_requirements.php.unsupported_from', '');

        $tooOld = version_compare(PHP_VERSION, $min, '<');
        $tooNew = $unsupportedFrom !== '' && version_compare(PHP_VERSION, $unsupportedFrom, '>=');

        // Where the customer changes it: hPanel is our reference host, cPanel the alternative.
        $where = 'In hPanel open "PHP Configuration" (in cPanel: "Select PHP Version" or "MultiPHP Manager")';

        $fix = '';
        if ($tooOld) {
            $fix = $where . ' and switch this domain to PHP ' . $min . ' or newer.';
        } elseif ($tooNew) {
            $fix = 'PHP ' . PHP_VERSION . ' is newer than this release supports. ' . $where
                . ' and switch this domain back to PHP ' . ($testedUpTo !== '' ? $testedUpTo : $min) . '.';
        }

        $rows[] = [
            'group' => 'PHP',
            'name' => 'PHP Version',
            'required' => $testedUpTo !== '' ? ($min . ' to ' . $testedUpTo) : ($min . ' or newer'),
            'actual' => PHP_VERSION,
            'status' => ($tooOld || $tooNew) ? 'fail' : 'pass',
            'fix' => $fix,
        ];
    }

    /**
     * @param list<array<string, string>> $rows
     */
    private function checkExtensions(array &$rows): void
    {
        foreach ((array) config('system_requirements.extensions.required', []) as $ext) {
            $loaded = extension_loaded($ext);
            $rows[] = [
                'group' => 'PHP Extensions',
                'name' => $ext,
                'required' => 'Enabled',
                'actual' => $loaded ? 'Enabled' : 'Missing',
                'status' => $loaded ? 'pass' : 'fail',
                'fix' => $loaded ? '' : 'In cPanel "Select PHP Version" → Extensions, tick "' . $ext . '" and save.',
            ];
        }

        foreach ((array) config('system_requirements.extensions.recommended', []) as $ext => $why) {
            $loaded = extension_loaded($ext);
            $rows[] = [
                'group' => 'PHP Extensions',
                'name' => $ext . ' (recommended)',
                'required' => 'Enabled — ' . $why,
                'actual' => $loaded ? 'Enabled' : 'Missing',
                'status' => $loaded ? 'pass' : 'warn',
                'fix' => $loaded ? '' : 'Optional: enable "' . $ext . '" in cPanel to unlock: ' . lcfirst($why) . '.',
            ];
        }
    }

    /**
     * @param list<array<string, string>> $rows
     */
    private function checkFunctions(array &$rows): void
    {
        $disabled = array_map('trim', explode(',', (string) ini_get('disable_functions')));

        $sets = [
            ['list' => (array) config('system_requirements.functions.required', []), 'failStatus' => 'fail'],
            ['list' => (array) config('system_requirements.functions.recommended', []), 'failStatus' => 'warn'],
        ];

        foreach ($sets as $set) {
            foreach ($set['list'] as $fn => $why) {
                $available = function_exists($fn) && !in_array($fn, $disabled, true);
                $rows[] = [
                    'group' => 'PHP Functions',
                    'name' => $fn . '()',
                    'required' => 'Not disabled — needed for: ' . lcfirst($why),
                    'actual' => $available ? 'Available' : 'Disabled by host',
                    'status' => $available ? 'pass' : $set['failStatus'],
                    'fix' => $available ? '' : 'Ask your host to remove "' . $fn . '" from the disable_functions list in php.ini (cPanel → MultiPHP INI Editor).',
                ];
            }
        }
    }

    /**
     * @param list<array<string, string>> $rows
     */
    private function checkWritablePaths(array &$rows): void
    {
        foreach ((array) config('system_requirements.writable_paths', []) as $path) {
            $fullPath = base_path($path);
            $writable = is_dir($fullPath) && is_writable($fullPath);
            $rows[] = [
                'group' => 'Folder Permissions',
                'name' => $path,
                'required' => 'Writable',
                'actual' => !is_dir($fullPath) ? 'Missing' : ($writable ? 'Writable' : 'Read-only'),
                'status' => $writable ? 'pass' : 'fail',
                'fix' => $writable ? '' : 'Set permissions 755 (or 775) on "' . $path . '" via cPanel File Manager or: chmod -R 775 ' . $path,
            ];
        }
    }

    /**
     * The log FILE, not just the folder.
     *
     * checkWritablePaths() above only tests the storage/logs *directory*, which
     * passes happily while today's laravel-Y-m-d.log inside it is owned by root
     * and unwritable by php-fpm — the exact state that used to 500 the whole
     * site. Nothing crashes because of it any more (config/logging.php swallows
     * the write failure), which makes it silent, which makes surfacing it here
     * the only way an admin ever finds out logging has stopped.
     *
     * @param list<array<string, string>> $rows
     */
    private function checkLogFileWritable(array &$rows): void
    {
        $configured = (string) config('logging.channels.daily.path', storage_path('logs/laravel.log'));
        $ext = pathinfo($configured, PATHINFO_EXTENSION) ?: 'log';
        $today = dirname($configured) . DIRECTORY_SEPARATOR
            . pathinfo($configured, PATHINFO_FILENAME) . '-' . now()->format('Y-m-d') . '.' . $ext;

        $exists = is_file($today);
        // A file that does not exist yet is fine as long as the folder allows
        // creating it — that is the normal state early on a fresh day.
        $ok = $exists ? is_writable($today) : is_writable(dirname($today));

        $owner = '';
        if ($exists && function_exists('posix_getpwuid')) {
            $info = @posix_getpwuid((int) @fileowner($today));
            $owner = is_array($info) ? (' — owned by "' . $info['name'] . '"') : '';
        }

        $rows[] = [
            'group' => 'Folder Permissions',
            'name' => "Today's log file (" . basename($today) . ')',
            'required' => 'Writable by the web server user',
            'actual' => $ok
                ? ($exists ? 'Writable' . $owner : 'Not created yet (folder is writable)')
                : 'Not writable' . $owner,
            'status' => $ok ? 'pass' : 'fail',
            'fix' => $ok ? '' : 'Logging has stopped (the site keeps working). Over SSH run: '
                . 'php artisan logs:repair — if that does not clear it, apply the one-time server fix '
                . 'in docs/LOG_PERMISSIONS_FIX.md so new log files inherit the right group.',
        ];
    }

    /**
     * @param list<array<string, string>> $rows
     */
    private function checkIniValues(array &$rows): void
    {
        foreach ((array) config('system_requirements.ini', []) as $key => $req) {
            $raw = (string) ini_get($key);
            $isTime = ($req['unit'] ?? '') === 'seconds';
            $actual = $isTime ? (float) $raw : $this->parseSize($raw);

            // 0 / -1 mean "unlimited" for both time and memory limits.
            $unlimited = $actual <= 0 && $raw !== '' && (float) $raw <= 0;
            $ok = $unlimited || $actual >= $req['min'];

            $rows[] = [
                'group' => 'PHP Limits (php.ini)',
                'name' => $key,
                'required' => 'At least ' . $req['label'] . ($isTime ? ' seconds' : '') . ' — ' . lcfirst($req['why']),
                'actual' => $unlimited ? 'Unlimited' : ($raw === '' ? 'Not set' : $raw),
                'status' => $ok ? 'pass' : 'warn',
                'fix' => $ok ? '' : 'Raise "' . $key . '" to ' . $req['label'] . ' in cPanel → MultiPHP INI Editor.',
            ];
        }
    }

    /**
     * @param list<array<string, string>> $rows
     */
    private function checkHttps(array &$rows): void
    {
        $url = (string) config('app.url');
        $isLocal = str_contains($url, 'localhost') || str_contains($url, '127.0.0.1');
        $https = str_starts_with($url, 'https://');

        $rows[] = [
            'group' => 'Security',
            'name' => 'HTTPS (SSL certificate)',
            'required' => 'APP_URL uses https:// in production',
            'actual' => $https ? 'Enabled' : ($isLocal ? 'Local development (http)' : 'Not enabled'),
            'status' => ($https || $isLocal) ? 'pass' : 'warn',
            'fix' => ($https || $isLocal) ? '' : 'Install a free SSL certificate (cPanel → SSL/TLS → Let\'s Encrypt), then update the Application URL to https:// on the Server & Updates page.',
        ];
    }

    /**
     * Resolve the true state of the public/storage link.
     *
     * IMPORTANT: is_link() returns FALSE for Windows junctions, and a Windows
     * junction is exactly what `php artisan storage:link` creates on Windows
     * (mklink /J). So an is_link()-only check misreports a perfectly working
     * junction as a "ghost folder". We instead resolve real paths and compare:
     *   - a genuine link (POSIX symlink OR Windows junction) resolves to
     *     storage/app/public,
     *   - a ghost (real copied directory) resolves to itself,
     *   - a missing path resolves to false.
     *
     * @return 'linked'|'ghost'|'missing'
     */
    public static function storageLinkState(): string
    {
        $link = public_path('storage');

        if (! file_exists($link) && ! is_link($link)) {
            return 'missing';
        }

        $resolvedLink = realpath($link);
        $resolvedTarget = realpath(storage_path('app/public'));

        if ($resolvedLink !== false && $resolvedTarget !== false && $resolvedLink === $resolvedTarget) {
            return 'linked';
        }

        // A POSIX symlink whose target dir doesn't exist yet is still a link,
        // not a ghost. is_link() catches that case on non-Windows systems.
        if (is_link($link)) {
            return 'linked';
        }

        return 'ghost';
    }

    /**
     * True when public/storage occupies the filesystem as a reparse point
     * (POSIX symlink or Windows junction) rather than a real directory.
     */
    public static function storageIsReparsePoint(string $link): bool
    {
        if (is_link($link)) {
            return true;
        }

        // Windows junction: realpath() resolves to a path other than itself.
        $resolved = realpath($link);
        if ($resolved === false) {
            return false;
        }

        $self = realpath(dirname($link));
        $self = $self === false ? $link : $self . DIRECTORY_SEPARATOR . basename($link);

        return strcasecmp($resolved, $self) !== 0;
    }

    /**
     * Safely clear whatever currently occupies public/storage so it can be
     * (re)linked. A symlink or Windows junction is removed AS A LINK (rmdir /
     * unlink) and never recursed into — otherwise File::deleteDirectory() would
     * follow the link and delete the real uploaded files inside
     * storage/app/public. Only a genuine ghost directory is deleted recursively.
     */
    public static function clearStoragePath(): void
    {
        $link = public_path('storage');

        if (! file_exists($link) && ! is_link($link)) {
            return; // nothing to clear
        }

        if (self::storageIsReparsePoint($link)) {
            // Drop the link itself only. rmdir() on a junction/dir-symlink
            // removes the reparse point and leaves the target contents intact.
            if (is_dir($link)) {
                @rmdir($link);
            } else {
                @unlink($link);
            }

            return;
        }

        // Genuine real directory (ghost) — safe to delete recursively.
        \Illuminate\Support\Facades\File::deleteDirectory($link);
    }

    /**
     * @param list<array<string, string>> $rows
     */
    private function checkStorageLink(array &$rows): void
    {
        $state = self::storageLinkState();

        if ($state === 'linked') {
            $status = 'pass';
            $actual = 'Linked correctly';
        } elseif ($state === 'ghost') {
            $status = 'fail';
            $actual = 'Ghost folder (real directory, not a link)';
        } else {
            $status = 'fail';
            $actual = 'Missing';
        }

        $rows[] = [
            'group' => 'File Storage',
            'name' => 'Public storage link',
            'required' => 'Symbolic link public/storage → storage/app/public',
            'actual' => $actual,
            'status' => $status,
            'fix' => $status === 'pass' ? '' : 'Use the "Fix Storage Link" button on the Server & Updates page (it removes ghost folders and relinks automatically).',
        ];
    }

    /**
     * Parse a php.ini size string ("128M", "1G") into bytes.
     */
    private function parseSize(string $size): float
    {
        $size = trim($size);
        if ($size === '') {
            return 0;
        }

        $unit = strtolower(substr($size, -1));
        $value = (float) $size;

        return match ($unit) {
            'g' => $value * 1024 * 1024 * 1024,
            'm' => $value * 1024 * 1024,
            'k' => $value * 1024,
            default => $value,
        };
    }
}
