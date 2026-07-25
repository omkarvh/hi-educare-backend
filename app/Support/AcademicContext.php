<?php

namespace App\Support;

/**
 * AcademicContext — Scoped Session Resolver
 *
 * This class allows any part of the application to temporarily override
 * which academic session is treated as "current". When set, the
 * Student::currentSession() relationship automatically resolves to
 * the specified session instead of the one marked `is_current = true`.
 *
 * Usage:
 *   // In a report controller that allows viewing past sessions:
 *   AcademicContext::setSession($request->session_id);
 *   // ... all existing code works unchanged ...
 *   // $student->currentSession now resolves to that session
 *
 *   // Or use the safe wrapper:
 *   AcademicContext::withinSession($sessionId, function () {
 *       // everything inside here sees the overridden session
 *   });
 */
class AcademicContext
{
    /** @var int|null The overridden session ID, or null for default behavior */
    protected static ?int $sessionId = null;

    /** @var bool "All sessions" mode — screens that honour it skip session filtering */
    protected static bool $all = false;

    /**
     * Set the active session context for this request cycle.
     * Pass null to reset to default behavior.
     */
    public static function setSession(?int $sessionId): void
    {
        static::$sessionId = $sessionId;
    }

    /**
     * Get the overridden session ID.
     * Returns null when no override is active (default behavior).
     */
    public static function getSessionId(): ?int
    {
        return static::$sessionId;
    }

    /**
     * Reset to default behavior (use `is_current = true` session).
     */
    public static function reset(): void
    {
        static::$sessionId = null;
        static::$all = false;
    }

    /**
     * The session id every strictly-scoped screen should filter by:
     * the pinned session when set, otherwise the school's current session.
     * Returns null in "All sessions" mode (callers skip the WHERE) or when
     * the school has no current session yet.
     */
    public static function effectiveId(): ?int
    {
        if (static::$all) {
            return null;
        }

        return static::$sessionId
            ?? app(\App\Services\Academic\AcademicYearService::class)->currentId();
    }

    /**
     * The effective session model (pin > current), or null in ALL mode /
     * when the school has no current session.
     */
    public static function effectiveSession(): ?\App\Models\AcademicSession
    {
        $id = static::effectiveId();

        return $id ? \App\Models\AcademicSession::find($id) : null;
    }

    /**
     * The effective session's [start-of-day, end-of-day] date window for
     * Recipe-B screens (tables without a session FK). Null in ALL mode or
     * for undated sessions — callers skip filtering.
     */
    public static function effectiveWindow(): ?array
    {
        return static::effectiveSession()?->dateWindow();
    }

    /**
     * Whether the user is looking at a session other than the school's current
     * one — i.e. browsing history.
     *
     * FOR PRESENTATION ONLY: banners, "read-only" hints, whether to show the
     * outcome column. It must NEVER decide which rows a query returns. Screens
     * declare that intent explicitly with Student::onRoster() / onRegister();
     * a query that silently changes meaning because of a pin set three clicks
     * ago is exactly the class of bug this whole layer exists to kill.
     */
    public static function isHistorical(): bool
    {
        return static::$sessionId !== null;
    }

    /**
     * Whether "All sessions" mode is active (explicit, per-screen opt-in).
     */
    public static function isAll(): bool
    {
        return static::$all;
    }

    /**
     * Enable/disable "All sessions" mode. Enabling clears any pinned session.
     */
    public static function setAll(bool $all = true): void
    {
        static::$all = $all;
        if ($all) {
            static::$sessionId = null;
        }
    }

    /**
     * Run a closure within a specific session context, then auto-reset.
     * Guarantees cleanup even if the closure throws an exception.
     *
     * @template T
     * @param int $sessionId
     * @param callable(): T $callback
     * @return T
     */
    public static function withinSession(int $sessionId, callable $callback): mixed
    {
        static::setSession($sessionId);
        try {
            return $callback();
        } finally {
            static::reset();
        }
    }
}
