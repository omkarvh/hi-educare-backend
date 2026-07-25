<?php

namespace App\Support;

use App\Models\Setting;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

/**
 * Cached accessor for the `admin_%` settings family (sidebar/navbar/theme controls).
 *
 * These keys are read on EVERY admin page render — by AdminLTEConfigServiceProvider
 * (sidebar/navbar/dark-mode) and by the published vendor master page.blade.php
 * (theme colours). Previously that meant two separate full settings reads per
 * request. This caches the small `admin_%` subset behind one key.
 *
 * Sole writer of `admin_%` keys is SuperAdmin\ThemeController::update(), which
 * calls forget() on save. A 6h TTL is a defensive backstop (e.g. seeders).
 */
class AdminUiSettings
{
    private const KEY = 'admin_ui:settings';

    /**
     * @return array<string,string> key => value, e.g. ['admin_theme' => 'default', ...]
     */
    public static function all(): array
    {
        try {
            return Cache::remember(self::KEY, now()->addHours(6), fn () => self::read());
        } catch (\Throwable $e) {
            // Cache store unavailable (e.g. cache table not migrated) — read directly.
            return self::read();
        }
    }

    public static function get(string $key, ?string $default = null): ?string
    {
        return self::all()[$key] ?? $default;
    }

    public static function forget(): void
    {
        try {
            Cache::forget(self::KEY);
        } catch (\Throwable $e) {
            // No-op: nothing cached yet / store unavailable.
        }
    }

    /**
     * @return array<string,string>
     */
    private static function read(): array
    {
        try {
            if (!Schema::hasTable('settings')) {
                return [];
            }
            return Setting::where('key', 'LIKE', 'admin_%')->pluck('value', 'key')->all();
        } catch (\Throwable $e) {
            return [];
        }
    }
}
