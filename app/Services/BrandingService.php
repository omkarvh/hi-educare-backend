<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\School;
use App\Models\Setting;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

/**
 * Resolves the white-label branding payload for the mobile apps.
 *
 * The ONE place where the three branding layers are merged, validated, derived,
 * and asserted complete. Every public method is total: it ALWAYS returns a
 * complete, valid payload (or [] for "no override"), and NEVER throws to the
 * caller. A branding failure is cosmetic by contract (see docs/dynamic-branding-
 * plan.md §0 N1/N4) — it must never 500 the endpoint or blank the app.
 *
 * Layering (per-key merge, low → high precedence):
 *   1. hardDefaultsFor()    — PHP constants, can never be empty (mirror of the
 *                             apps' Dart `Branding.fallback()`); per-app values
 *                             come from config/app_branding.php `defaults`.
 *   2. platformBrand()      — shared Setting keys, each value re-validated on read.
 *   3. platformAppOverlay() — per-app `brand_{app}_*` Setting keys.
 *   4. schoolOverride()     — schools.branding JSON (nullable, possibly partial).
 *   5. schoolAppOverlay()   — schools.branding['apps'][{app}].
 *
 * Layers 3 and 5 are the per-app dimension (see docs/per-app-branding-plan.md).
 * Every layer is optional and merged PER KEY, so a school can override just the
 * staff app's accent and inherit everything else. With no overlay rows the
 * resolved payload is byte-identical to the pre-per-app behaviour, which is what
 * keeps existing installs and already-shipped app binaries unchanged.
 *
 * $app is ALWAYS optional and always normalized through appKey(): an unknown or
 * missing app resolves the shared base brand rather than failing, because app
 * builds in the field predate the `?app=` parameter.
 */
class BrandingService
{
    /** Bump when the payload shape changes; apps tolerate unknown future versions. */
    public const SCHEMA_VERSION = 3; // v3: + per-app resolution (`app` echo)

    private const CACHE_TTL = 3600;

    /** Configurable color tokens (light/dark/on-colors are DERIVED, not stored). */
    private const COLOR_KEYS = ['primary', 'secondary', 'tertiary', 'accent'];

    /**
     * Canonical English terms, used only when TerminologyService itself is
     * unreachable. Mirror of the apps' Dart `Terminology.fallback()`.
     */
    private const TERMS_FALLBACK = [
        'class'   => ['singular' => 'Class', 'plural' => 'Classes'],
        'section' => ['singular' => 'Section', 'plural' => 'Sections'],
        'subject' => ['singular' => 'Subject', 'plural' => 'Subjects'],
    ];

    // =========================================================================
    // App registry
    // =========================================================================

    /**
     * The registered app keys (parent/staff/driver). Reads config so a fourth
     * app is one array entry. Total — a missing/corrupt config yields [], which
     * degrades the whole feature to the shared base brand.
     *
     * @return list<string>
     */
    public static function appKeys(): array
    {
        $apps = config('app_branding.apps');

        return is_array($apps) ? array_keys($apps) : [];
    }

    /**
     * Normalize an incoming app key: a registered key, or null for "no app"
     * (the shared base brand). NEVER throws and never rejects — an unknown app
     * must degrade, not 4xx, because branding is presentation-only and old app
     * builds send nothing at all.
     */
    public static function appKey(?string $app): ?string
    {
        if (!is_string($app)) {
            return null;
        }

        $app = strtolower(trim($app));

        return $app !== '' && in_array($app, self::appKeys(), true) ? $app : null;
    }

    /** Registry entry for an app, or [] when unknown. @return array<string, mixed> */
    public static function appConfig(?string $app): array
    {
        $app = self::appKey($app);
        $cfg = $app !== null ? config('app_branding.apps.' . $app) : null;

        return is_array($cfg) ? $cfg : [];
    }

    /**
     * The colour tokens an app actually consumes. Drives the admin UI and
     * validation only — the payload always carries the full set (see
     * buildPayload) so the Dart models never see a hole.
     *
     * @return list<string>
     */
    public static function tokensFor(?string $app): array
    {
        $tokens = self::appConfig($app)['tokens'] ?? null;

        if (!is_array($tokens)) {
            return self::COLOR_KEYS;
        }

        // Intersect so a typo in config can never introduce an unknown token.
        return array_values(array_intersect(self::COLOR_KEYS, $tokens));
    }

    // =========================================================================
    // Public API
    // =========================================================================

    /**
     * Cached resolve. Key is per-scope AND per-app; falls through to a live
     * resolve if the cache layer itself errors. Always returns a complete
     * payload.
     */
    public function resolveCached(?School $school, ?string $app = null): array
    {
        $app = self::appKey($app);
        $key = $this->cacheKey($school?->getKey(), $app);

        try {
            return Cache::remember($key, self::CACHE_TTL, fn () => $this->resolve($school, $app));
        } catch (\Throwable $e) {
            Log::warning('BrandingService: cache layer failed, resolving live', ['error' => $e->getMessage()]);
            return $this->resolve($school, $app);
        }
    }

    /**
     * Resolve the full payload through the five layers (per-key merge), then
     * derive light/dark/on-colors. Total — on any internal failure returns the
     * hard-default payload so the response is always complete and valid.
     */
    public function resolve(?School $school, ?string $app = null): array
    {
        $app = self::appKey($app);

        try {
            $platform     = $this->platformBrand();
            $platformApp  = $this->platformAppOverlay($app);
            $override     = $this->schoolOverride($school);
            $overrideApp  = $this->schoolAppOverlay($school, $app);

            // Later layers win per key; a blank value never reaches here because
            // each layer omits the keys it has nothing to say about.
            $appName = $overrideApp['app_name']
                ?? $override['app_name']
                ?? $platformApp['app_name']
                ?? $platform['app_name'];

            $logoPath = $overrideApp['logo_path']
                ?? $override['logo_path']
                ?? $platformApp['logo_path']
                ?? $platform['logo_path'];

            $colors = array_merge(
                $platform['colors'],
                $platformApp['colors'] ?? [],
                $override['colors'] ?? [],
                $overrideApp['colors'] ?? [],
            );

            return $this->buildPayload($appName, $logoPath, $colors, $school, $app);
        } catch (\Throwable $e) {
            Log::error('BrandingService: resolve failed, serving hard defaults', ['error' => $e->getMessage()]);
            $d = $this->hardDefaultsFor($app);
            return $this->buildPayload($d['app_name'], $d['logo_path'], $d['colors'], $school, $app);
        }
    }

    /**
     * Flush every branding cache — every app variant of every scope. Call from
     * any platform-level branding save.
     *
     * Missing one variant here is the classic per-app bug: the flushed variant
     * refreshes while the others serve the old brand for up to an hour.
     */
    public function flushAll(): void
    {
        $this->forgetScope(null);

        try {
            School::query()->select('id')->pluck('id')
                ->each(fn ($id) => $this->forgetScope($id));
        } catch (\Throwable $e) {
            Log::warning('BrandingService: flushAll could not enumerate schools', ['error' => $e->getMessage()]);
        }
    }

    /** Flush one school's branding cache (all app variants). */
    public function flushSchool(int|string $schoolId): void
    {
        $this->forgetScope($schoolId);
        $this->forgetScope(null); // platform name/logo may show pre-login; cheap to refresh
    }

    /**
     * Cache key for a (scope, app) pair. The app segment is what stops the first
     * app to fetch from poisoning the other two — see docs/per-app-branding-plan
     * §3.5. The base scope keeps its historical key so an in-flight cache from
     * before this change stays addressable.
     */
    private function cacheKey(int|string|null $schoolId, ?string $app): string
    {
        $scope = $schoolId !== null ? 'school:' . $schoolId : 'platform';

        return $app === null ? "branding:{$scope}" : "branding:{$app}:{$scope}";
    }

    /** Forget the base key plus every per-app variant for one scope. */
    private function forgetScope(int|string|null $schoolId): void
    {
        Cache::forget($this->cacheKey($schoolId, null));

        foreach (self::appKeys() as $app) {
            Cache::forget($this->cacheKey($schoolId, $app));
        }
    }

    // =========================================================================
    // Layers
    // =========================================================================

    /** Layer 1 — shared hard defaults. Mirror of the Flutter apps' Branding.fallback(). */
    public function hardDefaults(): array
    {
        return [
            'app_name'  => $this->cleanName((string) config('app.name', 'School ERP')),
            'logo_path' => null,
            'colors'    => [
                'primary'   => '#1A365D',
                'secondary' => '#9B2C2C',
                'tertiary'  => '#D4AF37',
                'accent'    => '#F37021',
            ],
        ];
    }

    /**
     * Layer 1, per app — the shared hard defaults with this app's shipped values
     * laid over them (config `defaults`), mirroring that app's Dart
     * `Branding.fallback()`. The driver app's teal accent is the reason this
     * exists: its shipped identity differs from the shared palette.
     *
     * Only ever reached when every configured layer above it is empty or the
     * resolve threw — it is the completeness backstop, not a routine layer.
     */
    public function hardDefaultsFor(?string $app): array
    {
        $base = $this->hardDefaults();

        foreach ((array) (self::appConfig($app)['defaults'] ?? []) as $token => $hex) {
            if (in_array($token, self::COLOR_KEYS, true) && ($clean = $this->sanitizeHex($hex))) {
                $base['colors'][$token] = $clean;
            }
        }

        return $base;
    }

    /** Layer 2 — platform brand from Setting table; every value re-validated. */
    public function platformBrand(): array
    {
        $defaults = $this->hardDefaults();

        try {
            $keys = array_merge(
                ['app_name', 'brand_app_logo'],
                array_map(fn ($c) => 'brand_' . $c, self::COLOR_KEYS),
            );
            $settings = Setting::whereIn('key', $keys)->pluck('value', 'key');

            $name = $this->cleanName((string) ($settings['app_name'] ?? ''));
            $logo = trim((string) ($settings['brand_app_logo'] ?? ''));

            $colors = [];
            foreach (self::COLOR_KEYS as $c) {
                $colors[$c] = $this->sanitizeHex($settings['brand_' . $c] ?? null) ?? $defaults['colors'][$c];
            }

            return [
                'app_name'  => $name !== '' ? $name : $defaults['app_name'],
                'logo_path' => $logo !== '' ? $logo : $defaults['logo_path'],
                'colors'    => $colors,
            ];
        } catch (\Throwable $e) {
            Log::warning('BrandingService: platform read failed, using hard defaults', ['error' => $e->getMessage()]);
            return $defaults;
        }
    }

    /**
     * Layer 3 — platform per-app overlay from `brand_{app}_*` Setting keys.
     * Returns [] for "no app" or "nothing configured"; only keys that are
     * actually set are returned, so a blank field inherits.
     */
    public function platformAppOverlay(?string $app): array
    {
        $app = self::appKey($app);
        if ($app === null) {
            return [];
        }

        try {
            $prefix = 'brand_' . $app . '_';
            $keys   = array_merge(
                [$prefix . 'app_name', $prefix . 'app_logo'],
                array_map(fn ($c) => $prefix . $c, self::COLOR_KEYS),
            );
            $settings = Setting::whereIn('key', $keys)->pluck('value', 'key');

            $out = [];

            $name = $this->cleanName((string) ($settings[$prefix . 'app_name'] ?? ''));
            if ($name !== '') {
                $out['app_name'] = $name;
            }

            $logo = trim((string) ($settings[$prefix . 'app_logo'] ?? ''));
            if ($logo !== '') {
                $out['logo_path'] = $logo;
            }

            $colors = [];
            foreach (self::COLOR_KEYS as $c) {
                if ($hex = $this->sanitizeHex($settings[$prefix . $c] ?? null)) {
                    $colors[$c] = $hex;
                }
            }
            if ($colors !== []) {
                $out['colors'] = $colors;
            }

            return $out;
        } catch (\Throwable $e) {
            Log::warning('BrandingService: platform app overlay read failed', [
                'app'   => $app,
                'error' => $e->getMessage(),
            ]);
            return [];
        }
    }

    /** Layer 4 — per-school override. Returns [] for "no/invalid override". */
    public function schoolOverride(?School $school): array
    {
        if (!$school) {
            return [];
        }

        try {
            $b = $school->branding; // 'array' cast; null when unset

            return is_array($b) ? $this->normalizeOverride($b) : [];
        } catch (\Throwable $e) {
            Log::warning('BrandingService: school override decode failed', [
                'school_id' => $school->getKey(),
                'error'     => $e->getMessage(),
            ]);
            return [];
        }
    }

    /**
     * Layer 5 — per-school, per-app overlay from schools.branding['apps'][$app].
     *
     * Same shape as the base block, so it goes through the same normalizer. The
     * `apps` block is a sibling of `terms` (academic wording) inside the shared
     * `schools.branding` column — every writer must merge, never assign.
     */
    public function schoolAppOverlay(?School $school, ?string $app): array
    {
        $app = self::appKey($app);
        if (!$school || $app === null) {
            return [];
        }

        try {
            $b = $school->branding;
            $block = is_array($b) ? ($b['apps'][$app] ?? null) : null;

            return is_array($block) ? $this->normalizeOverride($block) : [];
        } catch (\Throwable $e) {
            Log::warning('BrandingService: school app overlay decode failed', [
                'school_id' => $school->getKey(),
                'app'       => $app,
                'error'     => $e->getMessage(),
            ]);
            return [];
        }
    }

    /**
     * Validate one raw override block (base or per-app) into the internal shape.
     * Omits every key it has nothing valid to say about — that omission IS the
     * inheritance mechanism.
     *
     * @param array<string, mixed> $b
     */
    private function normalizeOverride(array $b): array
    {
        $out = [];

        if (!empty($b['app_name']) && is_string($b['app_name'])) {
            $name = $this->cleanName($b['app_name']);
            if ($name !== '') {
                $out['app_name'] = $name;
            }
        }

        if (!empty($b['logo_override']) && is_string($b['logo_override'])) {
            $out['logo_path'] = trim($b['logo_override']);
        }

        $colors = [];
        $bc = $b['colors'] ?? [];
        if (is_array($bc)) {
            foreach (self::COLOR_KEYS as $c) {
                if ($hex = $this->sanitizeHex($bc[$c] ?? null)) {
                    $colors[$c] = $hex;
                }
            }
        }
        if ($colors !== []) {
            $out['colors'] = $colors;
        }

        return $out;
    }

    // =========================================================================
    // Assembly + derivation
    // =========================================================================

    /** Final payload: completeness-guarded colors + derived shades + on-colors. */
    private function buildPayload(string $appName, ?string $logoPath, array $colors, ?School $school = null, ?string $app = null): array
    {
        $fallback = $this->hardDefaultsFor($app)['colors'];

        // N1 completeness guard: every required color present & valid, else default.
        foreach (self::COLOR_KEYS as $c) {
            if (empty($colors[$c]) || !$this->sanitizeHex($colors[$c])) {
                $colors[$c] = $fallback[$c];
            }
        }

        $primary = $colors['primary'];

        return [
            'schema_version'           => self::SCHEMA_VERSION,
            'app'                      => $app,
            'branding_dynamic_enabled' => $this->flagEnabled($app),
            'app_name'                 => $appName !== '' ? $appName : $this->hardDefaults()['app_name'],
            'logo_url'                 => $this->toLogoUrl($logoPath),
            'colors'                   => [
                'primary'      => $primary,
                'primaryLight' => $this->lighten($primary, 0.12),
                'primaryDark'  => $this->darken($primary, 0.14),
                'secondary'    => $colors['secondary'],
                'tertiary'     => $colors['tertiary'],
                'accent'       => $colors['accent'],
                'onPrimary'    => $this->onColor($primary),
                'onSecondary'  => $this->onColor($colors['secondary']),
            ],
        ] + $this->terminologySlice($school) + [
            'updated_at' => now()->toIso8601String(),
        ];
    }

    /**
     * The academic-wording slice of the payload (schema v2) — the apps' half of
     * docs/academic-terminology-plan.md Phase 4. Rides this payload so the apps
     * get per-school wording on a request they already make, with the ETag and
     * offline cache they already have.
     *
     * Total like everything else here: any failure degrades to canonical
     * English with the flag off, which the apps also hold as their compile-time
     * fallback. NOTE: because terms are baked into the CACHED branding payload,
     * every wording save must flush the branding cache too (both
     * updateTerminology endpoints do).
     */
    private function terminologySlice(?School $school): array
    {
        try {
            $t = app(TerminologyService::class)->resolveCached($school);

            return [
                'terminology_enabled' => (bool) ($t['terminology_enabled'] ?? false),
                'terms'               => $t['terms'] ?? self::TERMS_FALLBACK,
            ];
        } catch (\Throwable $e) {
            Log::warning('BrandingService: terminology slice failed, serving defaults', ['error' => $e->getMessage()]);

            return ['terminology_enabled' => false, 'terms' => self::TERMS_FALLBACK];
        }
    }

    /**
     * Effective feature flag for this app:
     *
     *     branding_dynamic_enabled AND brand_{app}_enabled
     *
     * The global switch stays the master kill switch (defaults OFF); the per-app
     * switch defaults ON (a missing row means "not opted out"), so adding the
     * per-app dimension cannot silently disable anything. Apps keep their
     * hardcoded theme when this is false.
     */
    private function flagEnabled(?string $app = null): bool
    {
        try {
            $app     = self::appKey($app);
            $appFlag = $app !== null ? 'brand_' . $app . '_enabled' : null;

            $values = Setting::whereIn('key', array_filter(['branding_dynamic_enabled', $appFlag]))
                ->pluck('value', 'key');

            if ((string) ($values['branding_dynamic_enabled'] ?? '') !== '1') {
                return false;
            }

            // Missing row = enabled; only an explicit '0' opts the app out.
            return $appFlag === null
                || !array_key_exists($appFlag, $values->all())
                || (string) $values[$appFlag] !== '0';
        } catch (\Throwable $e) {
            return false;
        }
    }

    /** Build an absolute logo URL from a storage path. Null-safe. */
    public function toLogoUrl(?string $path): ?string
    {
        $path = $path !== null ? trim($path) : '';
        if ($path === '') {
            return null;
        }
        if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
            return $path;
        }
        try {
            return Storage::disk('public')->url($path);
        } catch (\Throwable $e) {
            return null;
        }
    }

    // =========================================================================
    // Helpers — validation & color math
    // =========================================================================

    /** Return a normalized #RRGGBB, or null if the input is not a valid hex color. */
    private function sanitizeHex(mixed $value): ?string
    {
        if (!is_string($value)) {
            return null;
        }
        $value = trim($value);
        return preg_match('/^#[0-9A-Fa-f]{6}$/', $value) === 1 ? strtoupper($value) : null;
    }

    private function cleanName(string $name): string
    {
        return mb_substr(trim($name), 0, 40);
    }

    /** @return array{0:int,1:int,2:int} */
    private function hexToRgb(string $hex): array
    {
        $hex = ltrim($hex, '#');
        return [
            (int) hexdec(substr($hex, 0, 2)),
            (int) hexdec(substr($hex, 2, 2)),
            (int) hexdec(substr($hex, 4, 2)),
        ];
    }

    private function rgbToHex(int $r, int $g, int $b): string
    {
        $clamp = static fn (int $v): int => max(0, min(255, $v));
        return sprintf('#%02X%02X%02X', $clamp($r), $clamp($g), $clamp($b));
    }

    /** Mix toward white by $amount (0..1). */
    private function lighten(string $hex, float $amount): string
    {
        [$r, $g, $b] = $this->hexToRgb($hex);
        return $this->rgbToHex(
            (int) round($r + (255 - $r) * $amount),
            (int) round($g + (255 - $g) * $amount),
            (int) round($b + (255 - $b) * $amount),
        );
    }

    /** Mix toward black by $amount (0..1). */
    private function darken(string $hex, float $amount): string
    {
        [$r, $g, $b] = $this->hexToRgb($hex);
        return $this->rgbToHex(
            (int) round($r * (1 - $amount)),
            (int) round($g * (1 - $amount)),
            (int) round($b * (1 - $amount)),
        );
    }

    /**
     * Pick a readable foreground (dark slate vs white) for a given background by
     * perceived luminance — the server-side half of the contrast safety net (E12).
     */
    private function onColor(string $hex): string
    {
        [$r, $g, $b] = $this->hexToRgb($hex);
        $luminance = (0.299 * $r + 0.587 * $g + 0.114 * $b) / 255;
        return $luminance > 0.55 ? '#1E293B' : '#FFFFFF';
    }
}
