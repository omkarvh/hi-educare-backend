<?php

namespace App\Landing\Sections;

/**
 * A self-describing landing page section type (same pattern as payment
 * gateways): one class per type, discovered by SectionRegistry. The admin
 * picker, store() defaults and update() validation all read from here —
 * adding a section type is one class + its two blade partials
 * (landing-page/sections/{key}.blade.php + superadmin/.../forms/{key}.blade.php).
 */
abstract class SectionType
{
    /** The section_type value stored on landing_page_sections. */
    abstract public static function key(): string;

    /** Human name shown in the picker. */
    abstract public static function label(): string;

    /** Picker category: Hero | Content | Social proof | Conversion | Advanced. */
    public static function group(): string
    {
        return 'Content';
    }

    /** One-line picker description. */
    public static function blurb(): string
    {
        return 'Standard content section.';
    }

    /**
     * Inline SVG layout mock for the picker card, built from thumbPattern().
     * 120x80 viewBox; tones: a = accent, b = soft, c = mid.
     */
    public static function thumb(): string
    {
        $tones = ['a' => '#6366f1', 'b' => '#e0e7ff', 'c' => '#c7d2fe'];
        $out = '<svg viewBox="0 0 120 80" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">';
        $out .= '<rect x="0" y="0" width="120" height="80" rx="6" fill="#f8fafc"/>';
        foreach (static::thumbPattern() as $s) {
            if ($s[0] === 'c') {
                $out .= sprintf('<circle cx="%s" cy="%s" r="%s" fill="%s"/>', $s[1], $s[2], $s[3], $tones[$s[4]]);
            } elseif ($s[0] === 's') {
                $out .= $s[1]; // raw SVG element for special shapes
            } else {
                $out .= sprintf('<rect x="%s" y="%s" width="%s" height="%s" rx="%s" fill="%s"/>', $s[1], $s[2], $s[3], $s[4], $s[5], $tones[$s[6]]);
            }
        }
        return $out . '</svg>';
    }

    /**
     * Shape list for thumb(): ['r',x,y,w,h,rx,tone] | ['c',cx,cy,r,tone] | ['s','<raw svg>'].
     * Default mock per group; distinctive types override with their own layout.
     */
    protected static function thumbPattern(): array
    {
        return match (static::group()) {
            'Hero' => [
                ['r', 10, 18, 56, 7, 3, 'a'], ['r', 10, 30, 44, 5, 2, 'c'], ['r', 10, 39, 36, 4, 2, 'b'],
                ['r', 10, 52, 24, 9, 4, 'a'], ['r', 38, 52, 24, 9, 4, 'b'], ['r', 72, 16, 38, 48, 4, 'b'],
            ],
            'Social proof' => [
                ['c', 26, 28, 9, 'b'], ['c', 60, 28, 9, 'b'], ['c', 94, 28, 9, 'b'],
                ['r', 14, 44, 24, 4, 2, 'c'], ['r', 48, 44, 24, 4, 2, 'c'], ['r', 82, 44, 24, 4, 2, 'c'],
                ['r', 14, 52, 24, 3, 1, 'b'], ['r', 48, 52, 24, 3, 1, 'b'], ['r', 82, 52, 24, 3, 1, 'b'],
            ],
            'Conversion' => [
                ['r', 10, 24, 100, 32, 6, 'a'], ['r', 24, 33, 44, 5, 2, 'b'], ['r', 24, 43, 30, 8, 4, 'b'],
            ],
            'Advanced' => [
                ['r', 14, 20, 10, 6, 2, 'a'], ['r', 30, 20, 60, 5, 2, 'c'], ['r', 22, 30, 66, 5, 2, 'b'],
                ['r', 22, 38, 52, 5, 2, 'b'], ['r', 30, 46, 60, 5, 2, 'c'], ['r', 14, 54, 10, 6, 2, 'a'],
            ],
            default => [
                ['r', 34, 12, 52, 6, 3, 'a'],
                ['r', 12, 28, 28, 26, 4, 'b'], ['r', 46, 28, 28, 26, 4, 'b'], ['r', 80, 28, 28, 26, 4, 'b'],
                ['r', 12, 60, 28, 4, 2, 'c'], ['r', 46, 60, 28, 4, 2, 'c'], ['r', 80, 60, 28, 4, 2, 'c'],
            ],
        };
    }

    /** Picker card Font Awesome icon (used until thumb() exists). */
    public static function icon(): string
    {
        return 'fa-cube';
    }

    /** Seed `content` JSON on create; [] = start empty. */
    public static function defaults(): array
    {
        return [];
    }

    /** Override the admin-typed title on create (types with canned copy). */
    public static function defaultTitle(): ?string
    {
        return null;
    }

    /** Seed the subtitle on create. */
    public static function defaultSubtitle(): ?string
    {
        return null;
    }

    /** Extra validation rules merged into update() (keys like 'content.email'). */
    public static function rules(): array
    {
        return [];
    }
}
