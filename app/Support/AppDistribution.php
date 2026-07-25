<?php

declare(strict_types=1);

namespace App\Support;

use App\Models\AppRelease;
use App\Models\Setting;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Session;

/**
 * Shared read-side of the App Distribution feature: which audience the current
 * session belongs to, and which enabled apps (with store links + active
 * releases) that audience may download. Used by the "Get the Apps" drawer,
 * the topnav icon condition and AppDownloadController — one source of truth
 * for the appdist_* Setting keys written by the superadmin page.
 */
class AppDistribution
{
    /**
     * Audience of the current session:
     * 'superadmin' | 'school_admin' | 'staff' | 'parent' | null (guest).
     */
    public static function currentAudience(): ?string
    {
        if (Auth::check()) {
            $type = Auth::user()->user_type;
            if ($type === 'superadmin') {
                return 'superadmin';
            }
            if ($type === 'parent' || $type === 'student') {
                return 'parent';
            }

            // Every other panel user (teacher, accountant, …) counts as staff.
            return $type === 'school_admin' ? 'school_admin' : 'staff';
        }

        if (Auth::guard('portal')->check() || Session::has('active_student_id')) {
            return 'parent';
        }

        return null;
    }

    /** Whether an app is enabled and offered to the given audience. */
    public static function isEnabledFor(string $appKey, ?string $audience): bool
    {
        if ($audience === null) {
            return false;
        }

        $settings = self::settings();
        if (($settings["appdist_{$appKey}_enabled"] ?? '0') !== '1') {
            return false;
        }
        if ($audience === 'superadmin') {
            return true; // superadmins see every enabled app
        }

        $enabled = array_filter(explode(',', $settings["appdist_{$appKey}_audiences"] ?? ''));

        return in_array($audience, $enabled, true);
    }

    /** True when the audience has at least one downloadable app (topnav icon gate). */
    public static function anyAppFor(?string $audience): bool
    {
        return self::appsFor($audience) !== [];
    }

    /**
     * Enabled apps for an audience, ready for the drawer cards.
     *
     * @return array<string, array{
     *     label:string, icon:string, blurb:string,
     *     play_url:string, appstore_url:string,
     *     releases:array<string, AppRelease>
     * }> keyed by app_key; 'releases' keyed by platform, active release only.
     */
    public static function appsFor(?string $audience): array
    {
        if ($audience === null) {
            return [];
        }

        $out = [];
        $settings = self::settings();

        $active = AppRelease::query()->active()->get()
            ->keyBy(fn (AppRelease $r) => $r->app_key . '|' . $r->platform);

        foreach (config('app_distribution.apps', []) as $appKey => $app) {
            if (!self::isEnabledFor($appKey, $audience)) {
                continue;
            }

            $releases = [];
            foreach ($app['platforms'] as $platform) {
                if ($release = $active->get($appKey . '|' . $platform)) {
                    $releases[$platform] = $release;
                }
            }

            $playUrl  = trim($settings["appdist_{$appKey}_play_url"] ?? '');
            $storeUrl = trim($settings["appdist_{$appKey}_appstore_url"] ?? '');

            // Nothing to offer (no file, no store link) — skip the card entirely.
            if ($releases === [] && $playUrl === '' && $storeUrl === '') {
                continue;
            }

            $out[$appKey] = [
                'label'        => $app['label'],
                'icon'         => $app['icon'],
                'blurb'        => $app['blurb'],
                'play_url'     => $playUrl,
                'appstore_url' => $storeUrl,
                'releases'     => $releases,
            ];
        }

        return $out;
    }

    /**
     * Compare two version strings ("2.0.1", "v2.0.1", "2.0.1+3" …).
     * Returns 1 when $a > $b, -1 when $a < $b, 0 when equal,
     * or null when either side cannot be parsed into numeric segments.
     */
    public static function compareVersions(?string $a, ?string $b): ?int
    {
        $parse = function (?string $v): ?array {
            $v = trim((string) $v);
            $v = ltrim($v, 'vV');
            $v = strtok($v, '+-'); // drop build metadata / pre-release suffix
            if ($v === false || $v === '' || preg_match('/^\d+(\.\d+)*$/', $v) !== 1) {
                return null;
            }

            return array_map('intval', explode('.', $v));
        };

        $pa = $parse($a);
        $pb = $parse($b);
        if ($pa === null || $pb === null) {
            return null;
        }

        $len = max(count($pa), count($pb));
        for ($i = 0; $i < $len; $i++) {
            $x = $pa[$i] ?? 0;
            $y = $pb[$i] ?? 0;
            if ($x !== $y) {
                return $x <=> $y;
            }
        }

        return 0;
    }

    /** @return array<string,string> all appdist_* settings (single query). */
    private static function settings(): array
    {
        static $cache = null;
        if ($cache === null) {
            $cache = Setting::where('key', 'LIKE', 'appdist_%')->pluck('value', 'key')->toArray();
        }

        return $cache;
    }
}
