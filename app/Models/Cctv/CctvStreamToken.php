<?php

declare(strict_types=1);

namespace App\Models\Cctv;

use App\Models\School\BiometricDevice;
use App\Models\User;
use App\Traits\BelongsToSchool;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

/**
 * A short-lived capability to play ONE camera's stream.
 *
 * Slice 1 handed the wall a permanent MediaMTX URL. That was acceptable while
 * only school admins could watch — it was the same trust level as the existing
 * monitor page. It stops being acceptable the moment a PARENT holds the URL,
 * because a permanent link to a classroom camera can be pasted into a WhatsApp
 * group and keep working forever.
 *
 * So the URL becomes a capability instead of a secret: minted per view, pinned
 * to one camera path and one user, expiring in minutes, revocable by deleting a
 * row. Only the SHA-256 hash is stored — a database dump does not yield live
 * video.
 *
 * The media server validates it by calling back to
 * `POST /api/cctv/stream-auth` (see CctvStreamAuthController and the MediaMTX
 * setup notes in docs/cctv-module-plan.md). If that callback is not wired up,
 * the token still gates Laravel's own /watch endpoint — it just cannot stop
 * someone who already extracted the raw manifest URL.
 */
class CctvStreamToken extends Model
{
    use BelongsToSchool;

    /** Deliberately short. A view outlives it by silently re-minting. */
    public const TTL_MINUTES = 5;

    protected $fillable = [
        'school_id',
        'device_id',
        'user_id',
        'view_log_id',
        'token_hash',
        'stream_path',
        'viewer_type',
        'expires_at',
        'revoked_at',
        'last_used_at',
        'use_count',
        'issued_ip',
    ];

    protected $casts = [
        'expires_at'   => 'datetime',
        'revoked_at'   => 'datetime',
        'last_used_at' => 'datetime',
        'use_count'    => 'integer',
    ];

    public function device(): BelongsTo
    {
        return $this->belongsTo(BiometricDevice::class, 'device_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function viewLog(): BelongsTo
    {
        return $this->belongsTo(CctvViewLog::class, 'view_log_id');
    }

    /** The hash we store and look up by. Never store or log the plaintext. */
    public static function hash(string $plaintext): string
    {
        return hash('sha256', $plaintext);
    }

    /**
     * Mint a token for a camera the caller has ALREADY been authorised for.
     *
     * This method does not decide access — CctvAccessService does. Keeping the
     * decision out of here means there is exactly one place to audit for "who
     * may watch what", and no path that mints a token by accident.
     *
     * @return array{0: self, 1: string} the record and the plaintext token
     */
    public static function mint(
        BiometricDevice $camera,
        ?User $user,
        string $viewerType,
        ?int $viewLogId = null,
        ?string $ip = null
    ): array {
        $plaintext = Str::random(64);

        $token = static::create([
            'school_id'   => $camera->school_id,
            'device_id'   => $camera->id,
            'user_id'     => $user?->id,
            'view_log_id' => $viewLogId,
            'token_hash'  => static::hash($plaintext),
            'stream_path' => (string) $camera->stream_key,
            'viewer_type' => $viewerType,
            'expires_at'  => now()->addMinutes(static::TTL_MINUTES),
            'issued_ip'   => $ip,
        ]);

        return [$token, $plaintext];
    }

    /**
     * Resolve a plaintext token to a live record, or null.
     *
     * Runs WITHOUT the school scope on purpose: the media server's auth callback
     * is an unauthenticated server-to-server request, so there is no session to
     * scope by. The token itself carries the tenancy — it was minted against one
     * school's camera, and the caller must match `stream_path` to use it.
     */
    public static function resolve(string $plaintext, string $streamPath): ?self
    {
        return static::withoutGlobalScopes()
            ->where('token_hash', static::hash($plaintext))
            ->where('stream_path', $streamPath)
            ->whereNull('revoked_at')
            ->where('expires_at', '>', now())
            ->first();
    }

    public function isLive(): bool
    {
        return $this->revoked_at === null && $this->expires_at->isFuture();
    }

    public function revoke(): void
    {
        $this->forceFill(['revoked_at' => now()])->save();
    }

    public function markUsed(): void
    {
        $this->forceFill([
            'last_used_at' => now(),
            'use_count'    => $this->use_count + 1,
        ])->save();
    }
}
