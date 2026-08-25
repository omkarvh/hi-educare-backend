<?php

namespace App\Models;

use App\Traits\BelongsToSchool;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

/**
 * A per-school off-site backup destination (Cloudflare R2 / Backblaze B2 / Telegram bot).
 *
 * @see database/migrations/2026_08_02_230000_create_school_backup_destinations_table.php
 * @see docs/per-school-offsite-backup-plan.md
 *
 * IMPORTANT: uses the BelongsToSchool trait, which OWNS booted() (adds SchoolScope + auto
 * school_id). Do NOT define booted() on this model — doing so silently kills tenant scoping.
 */
class SchoolBackupDestination extends Model
{
    use BelongsToSchool;

    /** Supported drivers. */
    public const DRIVER_R2       = 'r2';
    public const DRIVER_B2       = 'b2';
    public const DRIVER_TELEGRAM = 'telegram';

    /** Telegram bot API sendDocument hard cap (bytes). 50 MB — cannot be raised without a
     *  self-hosted Bot API server. The push engine sends the DB-only dump and, if even that
     *  exceeds this, skips the upload and alerts instead. */
    public const TELEGRAM_MAX_BYTES = 50 * 1024 * 1024;

    /** Keys inside `config` that must never be shown back to the browser in full. */
    private const SECRET_KEYS = ['secret_access_key', 'application_key', 'bot_token'];

    protected $guarded = [];

    protected $casts = [
        'config'          => 'encrypted:array', // whole credential blob encrypted at rest (APP_KEY)
        'enabled'         => 'boolean',
        'retention_keep'  => 'integer',
        'last_success_at' => 'datetime',
        'last_error_at'   => 'datetime',
    ];

    /** Never leak the decrypted credentials through array/JSON serialisation. */
    protected $hidden = ['config'];

    // ---------------------------------------------------------------------
    // Driver helpers
    // ---------------------------------------------------------------------

    /** True for the S3-compatible drivers that get an automated, restorable vault. */
    public function isS3(): bool
    {
        return in_array($this->driver, [self::DRIVER_R2, self::DRIVER_B2], true);
    }

    public function isTelegram(): bool
    {
        return $this->driver === self::DRIVER_TELEGRAM;
    }

    /** Human label for the driver (for UI / notifications). */
    public function driverName(): string
    {
        return match ($this->driver) {
            self::DRIVER_R2       => 'Cloudflare R2',
            self::DRIVER_B2       => 'Backblaze B2',
            self::DRIVER_TELEGRAM => 'Telegram',
            default               => ucfirst((string) $this->driver),
        };
    }

    // ---------------------------------------------------------------------
    // S3 disk (built at runtime from decrypted creds — no .env / config edits)
    // ---------------------------------------------------------------------

    /** The bucket endpoint. R2 is derived from the account id; B2 is operator-supplied. */
    public function endpoint(): ?string
    {
        $c = $this->config ?? [];

        return match ($this->driver) {
            // Prefer an explicit endpoint (how Cloudflare presents R2 and how it's stored
            // now); fall back to deriving it from a legacy account_id if that's all we have.
            self::DRIVER_R2 => $c['endpoint']
                ?? (isset($c['account_id']) ? "https://{$c['account_id']}.r2.cloudflarestorage.com" : null),
            self::DRIVER_B2 => $c['endpoint'] ?? null,
            default         => null,
        };
    }

    /** R2 has no meaningful region ("auto"); B2 carries the region in its endpoint host. */
    public function region(): string
    {
        $c = $this->config ?? [];

        return match ($this->driver) {
            self::DRIVER_R2 => 'auto',
            self::DRIVER_B2 => $c['region'] ?? 'us-east-1',
            default         => 'us-east-1',
        };
    }

    /**
     * The Flysystem S3 config array for this destination. Maps each provider's credential
     * key names onto the common s3 driver keys.
     */
    public function s3DiskConfig(): array
    {
        $c = $this->config ?? [];

        // B2 names its credentials key_id / application_key; R2 uses the AWS names.
        $key    = $this->driver === self::DRIVER_B2 ? ($c['key_id'] ?? null)         : ($c['access_key_id'] ?? null);
        $secret = $this->driver === self::DRIVER_B2 ? ($c['application_key'] ?? null) : ($c['secret_access_key'] ?? null);

        return [
            'driver'                  => 's3',
            'key'                     => $key,
            'secret'                  => $secret,
            'region'                  => $this->region(),
            'bucket'                  => $c['bucket'] ?? null,
            'endpoint'                => $this->endpoint(),
            'use_path_style_endpoint' => true,
            'throw'                   => true, // surface failures so the push engine can record them
        ];
    }

    /**
     * Build a live Filesystem for this destination. Once-a-night usage, so building on the
     * fly from decrypted creds costs nothing on the hot path.
     *
     * @throws \RuntimeException if called on a non-S3 (Telegram) destination.
     */
    public function buildDisk(): Filesystem
    {
        if (! $this->isS3()) {
            throw new \RuntimeException("buildDisk() is only valid for S3 destinations, not [{$this->driver}].");
        }

        return Storage::build($this->s3DiskConfig());
    }

    /** Optional per-destination path prefix inside the bucket. */
    public function remotePrefix(): string
    {
        $prefix = trim((string) ($this->config['prefix'] ?? ''), '/');

        return $prefix === '' ? '' : $prefix . '/';
    }

    /** Full object key for a given backup filename inside this destination's bucket. */
    public function remotePath(string $filename): string
    {
        return $this->remotePrefix() . basename($filename);
    }

    // ---------------------------------------------------------------------
    // Safe display
    // ---------------------------------------------------------------------

    /**
     * A copy of the config safe to send to the browser: secret values are replaced with a
     * masked hint. The edit form re-submits the `__UNCHANGED__` sentinel for these (Phase 3).
     */
    public function maskedConfig(): array
    {
        $out = $this->config ?? [];

        foreach (self::SECRET_KEYS as $k) {
            if (! empty($out[$k])) {
                $val       = (string) $out[$k];
                $out[$k] = strlen($val) > 4 ? str_repeat('•', 8) . substr($val, -4) : str_repeat('•', 8);
            }
        }

        return $out;
    }
}
