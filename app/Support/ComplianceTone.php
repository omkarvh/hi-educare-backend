<?php

namespace App\Support;

/**
 * The single percentage→tone scale for the Compliance module.
 *
 * Before this, the dashboard used 80/50, the records list used 80/40 and the
 * checklist used 80/50 — so the same 45% rendered amber on one screen and red
 * on another. Every score, meter and ring now resolves its colour here.
 *
 * Keep the thresholds in sync with the .cmp-tone-* / .is-good|warn|bad rules in
 * public/css/compliance.css.
 */
class ComplianceTone
{
    public const GOOD_AT = 80;
    public const WARN_AT = 50;

    /** @return string good|warn|bad|none */
    public static function for(?float $percent): string
    {
        if ($percent === null) {
            return 'none';
        }
        if ($percent >= self::GOOD_AT) {
            return 'good';
        }
        return $percent >= self::WARN_AT ? 'warn' : 'bad';
    }

    /** The CSS custom property holding this tone's colour (for inline SVG/text). */
    public static function cssVar(?float $percent): string
    {
        return match (self::for($percent)) {
            'good' => 'var(--tpl-green-2)',
            'warn' => 'var(--tpl-amber)',
            'bad'  => 'var(--tpl-red)',
            default => 'var(--tpl-text-muted)',
        };
    }

    /** Tone for a qualitative risk level rather than a percentage. */
    public static function forRisk(string $level): string
    {
        return match ($level) {
            'low'    => 'good',
            'medium' => 'warn',
            'high'   => 'bad',
            default  => 'none',
        };
    }
}
