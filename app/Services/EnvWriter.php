<?php

declare(strict_types=1);

namespace App\Services;

/**
 * Crash-safe writer for the .env file.
 *
 * A plain file_put_contents on .env can leave the whole installation
 * unbootable if two requests race or the process dies mid-write. This
 * writer keeps a rolling backup and swaps new content in with an atomic
 * rename, so the live file is never in a half-written state.
 */
class EnvWriter
{
    /**
     * Read the current .env contents ('' when missing).
     */
    public static function read(): string
    {
        $envFile = app()->environmentFilePath();

        return file_exists($envFile) ? (string) file_get_contents($envFile) : '';
    }

    /**
     * Whether the .env file can be safely rewritten (file and its
     * directory writable — the directory is needed for the atomic rename).
     */
    public static function isWritable(): bool
    {
        $envFile = app()->environmentFilePath();

        return file_exists($envFile)
            && is_writable($envFile)
            && is_writable(dirname($envFile));
    }

    /**
     * Replace the .env contents atomically, keeping a rolling .env.backup.
     */
    public static function write(string $content): bool
    {
        $envFile = app()->environmentFilePath();

        if (!file_exists($envFile)) {
            return false;
        }

        // Rolling restore point in case the new values break the app.
        @copy($envFile, $envFile . '.backup');

        $tempFile = $envFile . '.tmp.' . getmypid();
        if (@file_put_contents($tempFile, $content, LOCK_EX) === false) {
            @unlink($tempFile);

            return false;
        }

        // rename() replaces the target atomically (Windows included on PHP 7.4+).
        if (!@rename($tempFile, $envFile)) {
            @unlink($tempFile);

            return false;
        }

        return true;
    }

    /**
     * Parse the physical .env into an associative array of KEY => value with
     * surrounding quotes stripped. Reads the file (not cached config) so it
     * reflects exactly what is on disk.
     *
     * @return array<string, string>
     */
    public static function parse(): array
    {
        $content = self::read();
        $pairs = [];

        foreach (preg_split('/\r\n|\r|\n/', $content) ?: [] as $line) {
            $line = ltrim($line);
            if ($line === '' || str_starts_with($line, '#')) {
                continue;
            }
            if (!preg_match('/^([A-Za-z_][A-Za-z0-9_]*)=(.*)$/', $line, $m)) {
                continue;
            }
            $value = trim($m[2]);
            // Strip a single layer of surrounding matching quotes.
            if (strlen($value) >= 2
                && (($value[0] === '"' && substr($value, -1) === '"')
                    || ($value[0] === "'" && substr($value, -1) === "'"))) {
                $value = substr($value, 1, -1);
            }
            $pairs[$m[1]] = $value;
        }

        return $pairs;
    }

    /**
     * Restore the rolling .env.backup written by the last write(). Returns
     * false when no backup exists — the caller surfaces that to the user.
     */
    public static function revert(): bool
    {
        $envFile = app()->environmentFilePath();
        $backup = $envFile . '.backup';

        if (!file_exists($backup)) {
            return false;
        }

        return self::write((string) file_get_contents($backup));
    }

    /**
     * Set one or more KEY=value pairs, replacing existing lines or appending
     * missing ones, then write the result atomically.
     *
     * Values are written as-is; callers must pre-quote values containing
     * spaces or special characters.
     *
     * @param array<string, string> $pairs
     */
    public static function set(array $pairs): bool
    {
        $content = self::read();
        if ($content === '') {
            return false;
        }

        foreach ($pairs as $key => $value) {
            $pattern = '/^' . preg_quote($key, '/') . '=.*$/m';
            if (preg_match($pattern, $content)) {
                $content = (string) preg_replace($pattern, $key . '=' . $value, $content);
            } else {
                $content = rtrim($content, "\r\n") . PHP_EOL . $key . '=' . $value . PHP_EOL;
            }
        }

        return self::write($content);
    }
}
