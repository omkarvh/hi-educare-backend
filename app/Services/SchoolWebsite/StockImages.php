<?php

declare(strict_types=1);

namespace App\Services\SchoolWebsite;

/**
 * Shipped artwork for the website builder. The SVGs are white-alpha drawings on
 * a transparent background, meant to be layered ABOVE the theme's primary
 * gradient (background-image: url(art), linear-gradient(...)) so they adapt to
 * any school palette. They are the permanent fallback whenever a school has
 * not uploaded real photography — a fresh site must never render a flat slab.
 */
class StockImages
{
    private const DIR = 'images/school-website/stock';

    /** Rotating hero artwork — index keeps multiple slides visually distinct. */
    public static function heroArt(int $index = 0): string
    {
        $files = ['hero-campus.svg', 'hero-classroom.svg', 'hero-growth.svg'];

        return asset(self::DIR.'/'.$files[$index % count($files)]);
    }

    /** 4:3 artwork for About-style media placeholders. */
    public static function aboutArt(): string
    {
        return asset(self::DIR.'/about-campus.svg');
    }

    /** Wide decorative texture for CTA / stats gradient bands. */
    public static function bandArt(): string
    {
        return asset(self::DIR.'/cta-pattern.svg');
    }

    /**
     * CSS value that layers artwork over the theme gradient. Use as the value
     * of `background-image` (background-size:cover recommended).
     */
    public static function themedLayer(string $art): string
    {
        return "url('{$art}'),linear-gradient(135deg,var(--sw-primary),var(--sw-secondary))";
    }
}
