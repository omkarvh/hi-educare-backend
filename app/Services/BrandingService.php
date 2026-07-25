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
 *   1. hardDefaults()  — PHP constants, can never be empty (mirror of the apps'
 *                        Dart `Branding.fallback()`).
 *   2. platformBrand() — Setting table keys, each value re-validated on read.
 *   3. schoolOverride()— schools.branding JSON (nullable, possibly partial/corrupt).
 */
class BrandingService
{
    /** Bump when the payload shape changes; apps tolerate unknown future versions. */
    public const SCHEMA_VERSION = 2; // v2: + terminology_enabled / terms (academic wording)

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
    // Public API
    // =========================================================================

    /**
     * Cached resolve. Key is per-scope; falls through to a live resolve if the
     * cache layer itself errors. Always returns a complete payload.
     */
    public function resolveCached(?School $school): array
    {
        $key = $school ? 'branding:school:' . $school->getKey() : 'branding:platform';

        try {
            return Cache::remember($key, self::CACHE_TTL, fn () => $this->resolve($school));
        } catch (\Throwable $e) {
            Log::warning('BrandingService: cache layer failed, resolving live', ['error' => $e->getMessage()]);
            return $this->resolve($school);
        }
    }

    /**
     * Resolve the full payload: hardDefaults <- platform <- school (per-key),
     * then derive light/dark/on-colors. Total — on any internal failure returns
     * the hard-default payload so the response is always complete and valid.
     */
    public function resolve(?School $school): array
    {
        try {
            $platform = $this->platformBrand();
            $override = $this->schoolOverride($school);

            $appName  = $override['app_name']  ?? $platform['app_name'];
            $logoPath = $override['logo_path'] ?? $platform['logo_path'];
            $colors   = array_merge($platform['colors'], $override['colors'] ?? []);

            return $this->buildPayload($appName, $logoPath, $colors, $school);
        } catch (\Throwable $e) {
            Log::error('BrandingService: resolve failed, serving hard defaults', ['error' => $e->getMessage()]);
            $d = $this->hardDefaults();
            return $this->buildPayload($d['app_name'], $d['logo_path'], $d['colors'], $school);
        }
    }

    /** Flush every branding cache. Call from any platform-level branding save. */
    public function flushAll(): void
    {
        Cache::forget('branding:platform');
        try {
            School::query()->select('id')->pluck('id')
                ->each(fn ($id) => Cache::forget('branding:school:' . $id));
        } catch (\Throwable $e) {
            Log::warning('BrandingService: flushAll could not enumerate schools', ['error' => $e->getMessage()]);
        }
    }

    /** Flush a single school's branding cache. Call from a per-school save. */
    public function flushSchool(int|string $schoolId): void
    {
        Cache::forget('branding:school:' . $schoolId);
        Cache::forget('branding:platform'); // platform name/logo may show pre-login; cheap to refresh
    }

    // =========================================================================
    // Layers
    // =========================================================================

    /** Layer 1 — hard defaults. Mirror of the Flutter apps' Branding.fallback(). */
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

    /** Layer 3 — per-school override. Returns [] for "no/invalid override". */
    public function schoolOverride(?School $school): array
    {
        if (!$school) {
            return [];
        }

        try {
            $b = $school->branding; // 'array' cast; null when unset
            if (!is_array($b)) {
                return [];
            }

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
        } catch (\Throwable $e) {
            Log::warning('BrandingService: school override decode failed', [
                'school_id' => $school->getKey(),
                'error'     => $e->getMessage(),
            ]);
            return [];
        }
    }

    // =========================================================================
    // Assembly + derivation
    // =========================================================================

    /** Final payload: completeness-guarded colors + derived shades + on-colors. */
    private function buildPayload(string $appName, ?string $logoPath, array $colors, ?School $school = null): array
    {
        $fallback = $this->hardDefaults()['colors'];

        // N1 completeness guard: every required color present & valid, else default.
        foreach (self::COLOR_KEYS as $c) {
            if (empty($colors[$c]) || !$this->sanitizeHex($colors[$c])) {
                $colors[$c] = $fallback[$c];
            }
        }

        $primary = $colors['primary'];

        return [
            'schema_version'           => self::SCHEMA_VERSION,
            'branding_dynamic_enabled' => $this->flagEnabled(),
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

    /** Master feature flag (defaults OFF). Apps keep hardcoded theme when false. */
    private function flagEnabled(): bool
    {
        try {
            return (string) Setting::where('key', 'branding_dynamic_enabled')->value('value') === '1';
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
