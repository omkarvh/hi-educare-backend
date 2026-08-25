<?php

declare(strict_types=1);

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;

/**
 * Single source of truth for media storage + URL generation.
 *
 * Two responsibilities:
 *
 *  1. PUBLIC vs PRIVATE routing. Some content (logos, gallery, website images)
 *     is public; some (student/staff documents, marksheets, admission papers,
 *     homework submissions — PII) must NOT be reachable by a permanent public
 *     URL. `config/media.php` lists the private folder prefixes. This class is
 *     the only place that decides, per path, which disk a file lives on and how
 *     its URL is produced:
 *       - public  → Storage::disk('public')->url()  (local symlink or CDN)
 *       - private → a short-lived signed link (presigned S3 URL on cloud, a
 *                   signed `media.private` route on local — never the raw file).
 *
 *  2. Disk switching. The whole app reads/writes media through here (and the
 *     switchable `public` / `media_private` disks), so flipping to a cloud
 *     bucket is a config change, not a code hunt across ~180 scattered
 *     `asset('storage/…')` calls that hardcoded the local symlink.
 *
 * Rule of thumb: store with `Media::store($file, $folder)`, render with
 * `Media::url($path)`, delete with `Media::delete($path)`. Never build media
 * URLs with `asset('storage/…')`, and never assume the `public` disk for a path.
 */
class Media
{
    /** The switchable private disk (storage/app/private locally, bucket private/ on cloud). */
    public const PRIVATE_DISK = 'media_private';

    /**
     * Resolve a stored path to a URL.
     *
     * - Empty/null paths return null (callers decide the placeholder).
     * - Already-absolute URLs / data URIs pass through untouched.
     * - Private paths (see config/media.php) return a short-lived signed URL.
     * - Everything else resolves against the given (public) disk, exactly as
     *   before, so the ~180 existing public call sites are unaffected.
     */
    public static function url(?string $path, string $disk = 'public'): ?string
    {
        $path = self::normalize($path);

        if ($path === null || self::isAbsolute($path)) {
            return $path;
        }

        if (self::isPrivate($path)) {
            return self::signedUrl($path);
        }

        try {
            return Storage::disk($disk)->url($path);
        } catch (\Throwable $e) {
            // A misconfigured cloud disk must never take a page down over an
            // image URL — fall back to the local public convention.
            return rtrim((string) config('app.url'), '/') . '/storage/' . $path;
        }
    }

    /**
     * Same as url() but returns the given fallback when the path is empty.
     */
    public static function urlOr(?string $path, string $fallback, string $disk = 'public'): string
    {
        return self::url($path, $disk) ?? $fallback;
    }

    /**
     * A short-lived signed URL for a private file.
     *
     * Cloud: a presigned S3 temporaryUrl() (falls back to the public disk URL
     * for legacy files not yet migrated into the private prefix).
     * Local: a signed `media.private` route that streams the file — the file
     * itself is not symlinked, so this is the only way to reach it.
     */
    public static function signedUrl(?string $path, ?int $ttlMinutes = null): ?string
    {
        $path = self::normalize($path);

        if ($path === null || self::isAbsolute($path)) {
            return $path;
        }

        $minutes = $ttlMinutes ?? (int) config('media.private_ttl', 30);

        if (self::privateDiskIsCloud()) {
            try {
                $disk = Storage::disk(self::PRIVATE_DISK);
                if ($disk->exists($path)) {
                    return $disk->temporaryUrl($path, now()->addMinutes($minutes));
                }
            } catch (\Throwable $e) {
                // fall through to the public-disk fallback below
            }

            // Legacy file: still on the (cloud) public disk, not yet migrated.
            try {
                return Storage::disk('public')->url($path);
            } catch (\Throwable $e) {
                return null;
            }
        }

        // Local: always go through the signed route (works for files stored on
        // media_private AND legacy files still under storage/app/public — the
        // controller checks both). The raw file has no public URL.
        try {
            return URL::temporarySignedRoute('media.private', now()->addMinutes($minutes), ['path' => $path]);
        } catch (\Throwable $e) {
            return null;
        }
    }

    /**
     * Store an uploaded file in the correct disk for its folder.
     *
     * Private folders (config/media.php) land on media_private; everything else
     * on the public disk. Returns the stored path (relative, disk-agnostic) to
     * persist in the DB — the same value Media::url() later resolves.
     */
    public static function store(UploadedFile $file, string $folder, ?string $name = null): string
    {
        $disk = self::diskFor($folder);

        return $name !== null
            ? $file->storeAs($folder, $name, $disk)
            : $file->store($folder, $disk);
    }

    /**
     * Duplicate an existing stored file into $folder, returning the new path
     * (or null if the source is missing).
     *
     * Used when cloning a record that owns media: sharing one path between two
     * rows means deleting either one takes the file out from under the other,
     * so the copy has to be real.
     *
     * Reads from wherever the source actually lives and writes to the disk the
     * TARGET folder maps to, so copying a public asset into a private folder
     * (or the reverse) lands correctly.
     */
    public static function copy(?string $path, string $folder): ?string
    {
        $path = self::normalize($path);

        if ($path === null || self::isAbsolute($path)) {
            return null;
        }

        try {
            $sourceDisk = Storage::disk(self::existingDiskName($path));

            if (!$sourceDisk->exists($path)) {
                return null;
            }

            $extension = pathinfo($path, PATHINFO_EXTENSION);
            $target = trim($folder, '/') . '/' . Str::random(40) . ($extension ? '.' . $extension : '');

            Storage::disk(self::diskFor($folder))->put($target, $sourceDisk->get($path));

            return $target;
        } catch (\Throwable $e) {
            return null;
        }
    }

    /**
     * Delete a stored file from wherever it actually lives (private disk if
     * present, else the public disk for legacy files). No-op on empty paths.
     */
    public static function delete(?string $path): void
    {
        $path = self::normalize($path);
        if ($path === null || self::isAbsolute($path)) {
            return;
        }

        try {
            Storage::disk(self::existingDiskName($path))->delete($path);
        } catch (\Throwable $e) {
            // deletion of an already-missing file is not worth surfacing
        }
    }

    /**
     * The disk a NEW file for this path/folder should be WRITTEN to.
     * Private prefixes → media_private; everything else → public.
     */
    public static function diskFor(?string $path): string
    {
        return self::isPrivate($path) ? self::PRIVATE_DISK : 'public';
    }

    /**
     * The disk an EXISTING file currently lives on — for reads, backups and
     * deletes. Checks the private disk first (new files) and falls back to the
     * public disk (legacy files not yet migrated), so nothing is ever missed.
     */
    public static function existingDiskName(string $path): string
    {
        $path = self::normalize($path) ?? '';

        if ($path !== '' && self::isPrivate($path)) {
            try {
                if (Storage::disk(self::PRIVATE_DISK)->exists($path)) {
                    return self::PRIVATE_DISK;
                }
            } catch (\Throwable $e) {
                // fall through to public
            }
        }

        return 'public';
    }

    /**
     * Whether a stored path is private (its first folder segment is listed in
     * config/media.php private_prefixes).
     */
    public static function isPrivate(?string $path): bool
    {
        $path = self::normalize($path);
        if ($path === null || self::isAbsolute($path)) {
            return false;
        }

        $segment = explode('/', $path, 2)[0];

        return in_array($segment, (array) config('media.private_prefixes', []), true);
    }

    /**
     * Normalise a stored value to a clean, disk-relative path:
     * trims, returns null for empty, passes absolute URLs / data URIs through
     * untouched, strips a leading slash and a legacy "storage/" prefix.
     */
    private static function normalize(?string $path): ?string
    {
        $path = $path !== null ? trim($path) : '';
        if ($path === '') {
            return null;
        }

        if (self::isAbsolute($path)) {
            return $path;
        }

        $path = ltrim($path, '/');
        if (str_starts_with($path, 'storage/')) {
            $path = substr($path, strlen('storage/'));
        }

        return $path;
    }

    private static function isAbsolute(string $path): bool
    {
        return (bool) preg_match('#^(https?:)?//#i', $path) || str_starts_with($path, 'data:');
    }

    private static function privateDiskIsCloud(): bool
    {
        return config('filesystems.disks.' . self::PRIVATE_DISK . '.driver') === 's3';
    }
}
