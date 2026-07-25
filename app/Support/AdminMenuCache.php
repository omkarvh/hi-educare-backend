<?php

namespace App\Support;

use Illuminate\Support\Facades\Cache;

/**
 * Versioned cache keys for the per-role sidebar menu payload built by
 * BuildMenuListener::renderRoleMenu().
 *
 * The role menu *structure* (RoleMenuStructure + MasterMenuItem) is global per
 * role and changes only when a superadmin edits the menu builder. Rather than
 * forgetting individual keys, we bump a global version token whenever those
 * models change (see their booted() hooks) — every cached payload keyed on the
 * old version is then ignored and expires via its TTL.
 *
 * School-specific module visibility (plan features, disabled/restricted modules)
 * is folded into the cache key as a signature by the caller, so a plan/module
 * change automatically yields a fresh key with no explicit invalidation.
 */
class AdminMenuCache
{
    private const VERSION_KEY = 'admin_menu:version';

    public static function version(): int
    {
        try {
            return (int) Cache::get(self::VERSION_KEY, 1);
        } catch (\Throwable $e) {
            return 1;
        }
    }

    /**
     * Invalidate all cached role-menu payloads by advancing the version token.
     * Called from RoleMenuStructure / MasterMenuItem model events.
     */
    public static function bump(): void
    {
        try {
            Cache::put(self::VERSION_KEY, self::version() + 1, now()->addYears(5));
        } catch (\Throwable $e) {
            // Cache store unavailable — nothing to invalidate.
        }
    }

    public static function payloadKey(int $roleId, string $signature): string
    {
        return 'admin_menu:v' . self::version() . ':role:' . $roleId . ':' . $signature;
    }
}
