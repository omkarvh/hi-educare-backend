<?php

declare(strict_types=1);

namespace App\Services\SchoolWebsite;

/**
 * Curated color palettes for the website builder. Each preset pairs a primary
 * with a darker secondary of the SAME hue family plus one accent, so a
 * non-technical admin can never produce a clashing combination (e.g. a green
 * button on a blue topbar). Raw pickers remain available as "Custom".
 */
class Palettes
{
    /**
     * @return array<string, array{label: string, primary: string, secondary: string, accent: string}>
     */
    public static function all(): array
    {
        return [
            'heritage-green'   => ['label' => 'Heritage Green',    'primary' => '#0f5132', 'secondary' => '#0a3622', 'accent' => '#c9a227'],
            'royal-blue'       => ['label' => 'Royal Blue',        'primary' => '#1d4ed8', 'secondary' => '#101d4d', 'accent' => '#f59e0b'],
            'wine-gold'        => ['label' => 'Wine & Gold',       'primary' => '#5b2333', 'secondary' => '#3a1420', 'accent' => '#b08d57'],
            'navy-crimson'     => ['label' => 'Navy & Crimson',    'primary' => '#0f2a52', 'secondary' => '#091a33', 'accent' => '#c53030'],
            'teal-sand'        => ['label' => 'Teal & Sand',       'primary' => '#0f766e', 'secondary' => '#0a4b46', 'accent' => '#d4a373'],
            'plum-amber'       => ['label' => 'Plum & Amber',      'primary' => '#5b21b6', 'secondary' => '#371471', 'accent' => '#f59e0b'],
            'charcoal-saffron' => ['label' => 'Charcoal & Saffron', 'primary' => '#334155', 'secondary' => '#1e293b', 'accent' => '#f59e0b'],
            'maroon-classic'   => ['label' => 'Classic Maroon',    'primary' => '#7f1d1d', 'secondary' => '#521212', 'accent' => '#d9a441'],
        ];
    }

    /** @return array{label: string, primary: string, secondary: string, accent: string}|null */
    public static function find(?string $key): ?array
    {
        return self::all()[$key] ?? null;
    }

    /** The preset key matching the given colors exactly, or null (= custom). */
    public static function match(?string $primary, ?string $secondary, ?string $accent): ?string
    {
        foreach (self::all() as $key => $p) {
            if (strcasecmp($p['primary'], (string) $primary) === 0
                && strcasecmp($p['secondary'], (string) $secondary) === 0
                && strcasecmp($p['accent'], (string) $accent) === 0) {
                return $key;
            }
        }

        return null;
    }
}
