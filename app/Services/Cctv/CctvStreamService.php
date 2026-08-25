<?php

declare(strict_types=1);

namespace App\Services\Cctv;

use App\Models\Cctv\CctvStreamToken;
use App\Models\Cctv\CctvViewLog;
use App\Models\School\BiometricDevice;
use App\Models\Student;
use App\Models\User;
use Illuminate\Http\Request;

/**
 * Turns an ALREADY-AUTHORISED view into a playable, revocable, logged session.
 *
 * Two things happen together and must not be separated:
 *   - a `cctv_view_logs` row opens, so the school can answer "who watched this
 *     room?" even for a session nobody closed cleanly;
 *   - a short-lived `cctv_stream_tokens` row mints, so the URL handed to the
 *     client is a capability that expires in minutes rather than a permanent
 *     link to a classroom.
 *
 * This service NEVER decides access. It takes a camera the caller has already
 * cleared through CctvAccessService and does the mechanical work. Keeping the
 * two apart is what makes "who may watch what" auditable in one file.
 *
 * The token rides in the manifest query string (`?cctv_token=…`). MediaMTX
 * validates it by calling back to /api/cctv/stream-auth. Where that callback is
 * not configured the token is still the thing Laravel checks on renew, and the
 * view log is written either way — so an unconfigured media server degrades to
 * Slice 1's guarantees rather than to none.
 */
class CctvStreamService
{
    /** Client heartbeat cadence the wall and the app use, in seconds. */
    public const HEARTBEAT_SECONDS = 30;

    /**
     * Open a view session for a camera the caller is already entitled to.
     *
     * @param  string       $viewerType  One of CctvViewLog::VIEWER_*
     * @param  Student|null $student     For a parent view: the child that justified it.
     * @return array{stream_url: string, expires_at: string, view_log_id: int, renew_in: int}
     */
    public function openView(
        BiometricDevice $camera,
        ?User $user,
        string $viewerType,
        Request $request,
        ?Student $student = null
    ): array {
        $log = CctvViewLog::create([
            'school_id'    => $camera->school_id,
            'device_id'    => $camera->id,
            'viewer_type'  => $viewerType,
            'viewer_id'    => $user?->id,
            'student_id'   => $student?->id,
            'started_at'   => now(),
            'last_seen_at' => now(),
            'ip_address'   => $request->ip(),
            'user_agent'   => mb_substr((string) $request->userAgent(), 0, 512),
        ]);

        [$token, $plaintext] = CctvStreamToken::mint(
            $camera,
            $user,
            $viewerType,
            $log->id,
            $request->ip()
        );

        return [
            'stream_url'  => $this->tokenisedUrl($camera, $plaintext),
            'expires_at'  => $token->expires_at->toIso8601String(),
            'view_log_id' => $log->id,
            // Renew a little before expiry so playback never stalls on a token
            // that died mid-segment.
            'renew_in'    => max(30, (CctvStreamToken::TTL_MINUTES * 60) - 60),
        ];
    }

    /**
     * Mint a fresh token for a session that is still running.
     *
     * Re-authorisation is the CALLER's job — it must ask CctvAccessService
     * again, not assume the original grant still holds. A parent's window can
     * close mid-view, and a renew that skipped the check would let a session
     * started at 15:29 run all evening.
     *
     * @return array{stream_url: string, expires_at: string, renew_in: int}
     */
    public function renew(BiometricDevice $camera, ?User $user, string $viewerType, Request $request, ?int $viewLogId = null): array
    {
        $log = $viewLogId ? $this->openLogFor($viewLogId, $camera, $user) : null;

        if ($log) {
            $log->forceFill(['last_seen_at' => now()])->save();
        }

        [$token, $plaintext] = CctvStreamToken::mint(
            $camera,
            $user,
            $viewerType,
            $log?->id,
            $request->ip()
        );

        return [
            'stream_url' => $this->tokenisedUrl($camera, $plaintext),
            'expires_at' => $token->expires_at->toIso8601String(),
            'renew_in'   => max(30, (CctvStreamToken::TTL_MINUTES * 60) - 60),
        ];
    }

    /**
     * Client heartbeat. Keeps the log's duration honest for sessions that end
     * by the tab being closed rather than by a clean stop.
     */
    public function heartbeat(int $viewLogId, ?User $user): bool
    {
        $log = $this->openLogFor($viewLogId, null, $user);

        if (!$log) {
            return false;
        }

        $log->forceFill(['last_seen_at' => now()])->save();

        return true;
    }

    /**
     * Close a session and kill its tokens, so "stop watching" actually stops the
     * stream rather than just hiding the player.
     */
    public function closeView(int $viewLogId, ?User $user): bool
    {
        $log = $this->openLogFor($viewLogId, null, $user);

        if (!$log) {
            return false;
        }

        CctvStreamToken::where('view_log_id', $log->id)
            ->whereNull('revoked_at')
            ->update(['revoked_at' => now()]);

        $log->close(now());

        return true;
    }

    /**
     * Sweep sessions whose client stopped reporting — a closed laptop, a killed
     * app. Without this an abandoned view stays "open" forever and the access
     * log reads as though someone is still watching.
     */
    public function reapStaleSessions(int $graceSeconds = 180): int
    {
        $cutoff = now()->subSeconds($graceSeconds);

        $stale = CctvViewLog::withoutGlobalScopes()
            ->open()
            ->where(function ($q) use ($cutoff) {
                $q->where('last_seen_at', '<', $cutoff)
                    ->orWhere(fn ($q2) => $q2->whereNull('last_seen_at')->where('started_at', '<', $cutoff));
            })
            ->get();

        foreach ($stale as $log) {
            CctvStreamToken::withoutGlobalScopes()
                ->where('view_log_id', $log->id)
                ->whereNull('revoked_at')
                ->update(['revoked_at' => now()]);

            $log->close();
        }

        return $stale->count();
    }

    /**
     * The HLS manifest URL with the capability attached.
     *
     * Built here and nowhere else, so there is exactly one place that decides
     * what a client is handed — and no blade or Flutter screen can quietly
     * assemble an untokenised URL of its own.
     */
    private function tokenisedUrl(BiometricDevice $camera, string $plaintext): string
    {
        $base = $camera->hlsStreamUrl();

        return $base . (str_contains($base, '?') ? '&' : '?') . 'cctv_token=' . $plaintext;
    }

    /**
     * Fetch an OPEN log row, proving it belongs to the caller (and camera).
     *
     * The ownership check is why a stray view_log_id cannot be used to close or
     * keep alive somebody else's session.
     */
    private function openLogFor(int $viewLogId, ?BiometricDevice $camera, ?User $user): ?CctvViewLog
    {
        $query = CctvViewLog::query()->open()->where('id', $viewLogId);

        if ($user) {
            $query->where('viewer_id', $user->id);
        }
        if ($camera) {
            $query->where('device_id', $camera->id);
        }

        return $query->first();
    }
}
