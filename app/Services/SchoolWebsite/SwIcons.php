<?php

declare(strict_types=1);

namespace App\Services\SchoolWebsite;

use Illuminate\Support\HtmlString;

/**
 * Consistent stroke-style SVG icon set for the public school website.
 * Replaces emoji (which render as inconsistent OS glyphs and read cheap).
 *
 * render() accepts an icon NAME, a legacy emoji, or an HTML entity string and
 * always produces a themed inline SVG when it can — raw emoji only as a last
 * resort for values it does not recognise.
 */
class SwIcons
{
    /** @var array<string, string> icon name => inner SVG markup (24x24 grid) */
    private const ICONS = [
        'graduation-cap' => '<path d="M22 10v6"/><path d="M2 10l10-5 10 5-10 5z"/><path d="M6 12.5V17c3.2 2.6 8.8 2.6 12 0v-4.5"/>',
        'book-open' => '<path d="M2 3h6a4 4 0 0 1 4 4v14a3 3 0 0 0-3-3H2z"/><path d="M22 3h-6a4 4 0 0 0-4 4v14a3 3 0 0 1 3-3h7z"/>',
        'book-stack' => '<path d="M4 20h14a2 2 0 0 0 2-2V8"/><rect x="4" y="3" width="12" height="5" rx="1"/><rect x="6" y="8" width="12" height="5" rx="1"/><rect x="4" y="13" width="12" height="5" rx="1"/>',
        'microscope' => '<path d="M6 18h8"/><path d="M3 22h18"/><path d="M14 22a7 7 0 1 0 0-14h-1"/><path d="M9 14h2"/><path d="M9 12a2 2 0 0 1-2-2V6h6v4a2 2 0 0 1-2 2Z"/><path d="M12 6V3a1 1 0 0 0-1-1H9a1 1 0 0 0-1 1v3"/>',
        'flask' => '<path d="M10 2v7.5a2 2 0 0 1-.2.9L4.7 20.5a1 1 0 0 0 .9 1.5h12.8a1 1 0 0 0 .9-1.5L14.2 10.4a2 2 0 0 1-.2-.9V2"/><path d="M8.5 2h7"/><path d="M7 16h10"/>',
        'atom' => '<circle cx="12" cy="12" r="1.4"/><ellipse cx="12" cy="12" rx="9" ry="3.6"/><ellipse cx="12" cy="12" rx="9" ry="3.6" transform="rotate(60 12 12)"/><ellipse cx="12" cy="12" rx="9" ry="3.6" transform="rotate(-60 12 12)"/>',
        'monitor' => '<rect x="2" y="3" width="20" height="14" rx="2"/><path d="M8 21h8"/><path d="M12 17v4"/>',
        'laptop' => '<path d="M20 16V7a2 2 0 0 0-2-2H6a2 2 0 0 0-2 2v9"/><path d="M2.5 16h19l1 2.5a1 1 0 0 1-.95 1.5H2.45a1 1 0 0 1-.95-1.5z"/>',
        'presentation' => '<path d="M2 3h20"/><path d="M21 3v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V3"/><path d="m7 21 5-5 5 5"/>',
        'landmark' => '<path d="M3 22h18"/><path d="M6 18v-7"/><path d="M10 18v-7"/><path d="M14 18v-7"/><path d="M18 18v-7"/><path d="M12 2 3 7h18z"/>',
        'school-building' => '<path d="M3 21V9l9-6 9 6v12"/><path d="M3 21h18"/><path d="M10 21v-5a2 2 0 0 1 4 0v5"/><rect x="6" y="11" width="3" height="3"/><rect x="15" y="11" width="3" height="3"/>',
        'trophy' => '<path d="M6 9H4.5a2.5 2.5 0 0 1 0-5H6"/><path d="M18 9h1.5a2.5 2.5 0 0 0 0-5H18"/><path d="M4 22h16"/><path d="M10 14.66V17c0 .55-.47.98-.97 1.21C7.85 18.75 7 20.24 7 22"/><path d="M14 14.66V17c0 .55.47.98.97 1.21C16.15 18.75 17 20.24 17 22"/><path d="M18 2H6v7a6 6 0 0 0 12 0V2Z"/>',
        'award' => '<circle cx="12" cy="8" r="6"/><path d="M15.5 12.9 17 22l-5-3-5 3 1.5-9.1"/>',
        'football' => '<circle cx="12" cy="12" r="10"/><path d="M12 8.6l3.2 2.3-1.2 3.8h-4l-1.2-3.8z"/><path d="M12 8.6V4.4M15.2 10.9l4-1.3M14 14.7l2.5 3.4M10 14.7l-2.5 3.4M8.8 10.9l-4-1.3"/>',
        'activity' => '<path d="M22 12h-2.5a2 2 0 0 0-1.9 1.5l-2.4 8.3a.25.25 0 0 1-.5 0L9.2 2.2a.25.25 0 0 0-.5 0L6.4 10.5A2 2 0 0 1 4.5 12H2"/>',
        'bus' => '<path d="M4 6a2 2 0 0 1 2-2h12a2 2 0 0 1 2 2v11h-2M4 17V6"/><path d="M4 11h16"/><path d="M4 17H2v-6l2-5"/><circle cx="8" cy="18" r="2"/><circle cx="16" cy="18" r="2"/><path d="M10 18h4"/>',
        'users' => '<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/>',
        'user' => '<path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/>',
        'heart' => '<path d="M19 14c1.49-1.46 3-3.21 3-5.5A5.5 5.5 0 0 0 16.5 3c-1.76 0-3 .5-4.5 2-1.5-1.5-2.74-2-4.5-2A5.5 5.5 0 0 0 2 8.5c0 2.3 1.5 4.05 3 5.5l7 7Z"/>',
        'star' => '<path d="m12 2 3.09 6.26L22 9.27l-5 4.87L18.18 21 12 17.77 5.82 21 7 14.14l-5-4.87 6.91-1.01z"/>',
        'target' => '<circle cx="12" cy="12" r="10"/><circle cx="12" cy="12" r="6"/><circle cx="12" cy="12" r="2"/>',
        'leaf' => '<path d="M11 20A7 7 0 0 1 9.8 6.1C15.5 5 17 4.48 19 2c1 2 2 4.18 2 8 0 5.5-4.78 10-10 10Z"/><path d="M2 21c0-3 1.85-5.36 5.08-6C9.5 14.52 12 13 13 12"/>',
        'handshake' => '<path d="m11 17 2 2a1.5 1.5 0 0 0 3-3"/><path d="m14 14 2.5 2.5a1.5 1.5 0 0 0 3-3l-3.88-3.88a3 3 0 0 0-4.24 0l-.88.88a1 1 0 0 1-3-3l2.81-2.81a5.79 5.79 0 0 1 7.06-.87l.47.28a2 2 0 0 0 1.42.25L21 4"/><path d="m21 3 1 11h-2"/><path d="M3 3 2 14l6.5 6.5a1.5 1.5 0 0 0 3-3"/><path d="M3 4h8"/>',
        'shield-check' => '<path d="M20 13c0 5-3.5 7.5-7.66 8.95a1 1 0 0 1-.67-.01C7.5 20.5 4 18 4 13V6a1 1 0 0 1 1-1c2 0 4.5-1.2 6.24-2.72a1.17 1.17 0 0 1 1.52 0C14.51 3.81 17 5 19 5a1 1 0 0 1 1 1z"/><path d="m9 12 2 2 4-4"/>',
        'lightbulb' => '<path d="M15 14c.2-1 .7-1.7 1.5-2.5 1-.9 1.5-2.2 1.5-3.5A6 6 0 0 0 6 8c0 1 .2 2.2 1.5 3.5.7.7 1.3 1.5 1.5 2.5"/><path d="M9 18h6"/><path d="M10 22h4"/>',
        'compass' => '<circle cx="12" cy="12" r="10"/><path d="m16.24 7.76-2.12 6.36-6.36 2.12 2.12-6.36z"/>',
        'globe' => '<circle cx="12" cy="12" r="10"/><path d="M2 12h20"/><path d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"/>',
        'calculator' => '<rect x="4" y="2" width="16" height="20" rx="2"/><path d="M8 6h8"/><path d="M8 11h.01M12 11h.01M16 11h.01M8 15h.01M12 15h.01M16 15h.01M8 19h.01M12 19h.01M16 19h.01"/>',
        'pencil' => '<path d="M17 3a2.85 2.83 0 1 1 4 4L7.5 20.5 2 22l1.5-5.5Z"/><path d="m15 5 4 4"/>',
        'calendar' => '<rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4"/><path d="M8 2v4"/><path d="M3 10h18"/>',
        'megaphone' => '<path d="m3 11 18-5v12L3 14v-3z"/><path d="M11.6 16.8a3 3 0 1 1-5.8-1.6"/>',
        'bell' => '<path d="M6 8a6 6 0 0 1 12 0c0 7 3 9 3 9H3s3-2 3-9"/><path d="M10.3 21a1.94 1.94 0 0 0 3.4 0"/>',
        'phone' => '<path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"/>',
        'mail' => '<rect x="2" y="4" width="20" height="16" rx="2"/><path d="m22 7-10 5L2 7"/>',
        'map-pin' => '<path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0Z"/><circle cx="12" cy="10" r="3"/>',
        'clock' => '<circle cx="12" cy="12" r="10"/><path d="M12 6v6l4 2"/>',
        'music' => '<path d="M9 18V5l12-2v13"/><circle cx="6" cy="18" r="3"/><circle cx="18" cy="16" r="3"/>',
        'palette' => '<path d="M12 22a10 10 0 1 1 10-10c0 1.66-1.34 3-3 3h-2a2 2 0 0 0-2 2c0 .5.2 1 .54 1.36.34.36.46.86.46 1.14a2.5 2.5 0 0 1-2.5 2.5Z"/><circle cx="7.5" cy="11.5" r=".8"/><circle cx="10.5" cy="7.5" r=".8"/><circle cx="14.5" cy="7.5" r=".8"/><circle cx="17.5" cy="11.5" r=".8"/>',
        'camera' => '<path d="M14.5 4h-5L7 7H4a2 2 0 0 0-2 2v9a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2V9a2 2 0 0 0-2-2h-3l-2.5-3z"/><circle cx="12" cy="13" r="3"/>',
        'sun' => '<circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.93 4.93l1.41 1.41M17.66 17.66l1.41 1.41M2 12h2M20 12h2M4.93 19.07l1.41-1.41M17.66 6.34l1.41-1.41"/>',
        'home' => '<path d="m3 9 9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><path d="M9 22V12h6v10"/>',
        'check-circle' => '<circle cx="12" cy="12" r="10"/><path d="m9 12 2 2 4-4"/>',
        'sparkle' => '<path d="M9.9 15.5a2 2 0 0 0-1.4-1.4L2.4 12.5a.5.5 0 0 1 0-1l6.1-1.6a2 2 0 0 0 1.4-1.4L11.5 2.4a.5.5 0 0 1 1 0l1.6 6.1a2 2 0 0 0 1.4 1.4l6.1 1.6a.5.5 0 0 1 0 1l-6.1 1.6a2 2 0 0 0-1.4 1.4l-1.6 6.1a.5.5 0 0 1-1 0z"/>',
        'flag' => '<path d="M4 15s1-1 4-1 5 2 8 2 4-1 4-1V3s-1 1-4 1-5-2-8-2-4 1-4 1z"/><path d="M4 22v-7"/>',
        'zap' => '<path d="M13 2 3 14h9l-1 8 10-12h-9l1-8z"/>',
        'telescope' => '<circle cx="12" cy="12" r="10"/><path d="m16.24 7.76-2.12 6.36-6.36 2.12 2.12-6.36z"/>',
        'printer' => '<path d="M6 9V2h12v7"/><rect x="6" y="14" width="12" height="8"/><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/>',
        'file-text' => '<path d="M15 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V7z"/><path d="M14 2v5h5"/><path d="M16 13H8"/><path d="M16 17H8"/><path d="M10 9H8"/>',
        'facebook' => '<path d="M18 2h-3a5 5 0 0 0-5 5v3H7v4h3v8h4v-8h3l1-4h-4V7a1 1 0 0 1 1-1h3z"/>',
        'instagram' => '<rect x="2" y="2" width="20" height="20" rx="5"/><path d="M16 11.37A4 4 0 1 1 12.63 8 4 4 0 0 1 16 11.37z"/><path d="M17.5 6.5h.01"/>',
        'youtube' => '<path d="M2.5 17a24.12 24.12 0 0 1 0-10 2 2 0 0 1 1.4-1.4 49.56 49.56 0 0 1 16.2 0A2 2 0 0 1 21.5 7a24.12 24.12 0 0 1 0 10 2 2 0 0 1-1.4 1.4 49.55 49.55 0 0 1-16.2 0A2 2 0 0 1 2.5 17"/><path d="m10 15 5-3-5-3z"/>',
        'twitter-x' => '<path d="M4 4l7.2 9.6L4.4 20h2.2l5.6-5.4L16.8 20H20l-7.5-10L18.9 4h-2.2l-5 4.9L8 4z"/>',
    ];

    /** @var array<string, string> legacy emoji => icon name */
    private const EMOJI_MAP = [
        '🎓' => 'graduation-cap',
        '📚' => 'book-open',
        '📖' => 'book-open',
        '🔬' => 'microscope',
        '🧪' => 'flask',
        '⚗️' => 'flask',
        '⚛️' => 'atom',
        '🖥️' => 'monitor',
        '🖥' => 'monitor',
        '💻' => 'laptop',
        '🏫' => 'school-building',
        '🏛️' => 'landmark',
        '🏛' => 'landmark',
        '🏆' => 'trophy',
        '🥇' => 'award',
        '⚽' => 'football',
        '🏀' => 'football',
        '🏃' => 'activity',
        '🚌' => 'bus',
        '👩‍🏫' => 'presentation',
        '👨‍🏫' => 'presentation',
        '🎭' => 'music',
        '🎵' => 'music',
        '🎶' => 'music',
        '🎨' => 'palette',
        '🎯' => 'target',
        '🌱' => 'leaf',
        '🌍' => 'globe',
        '🤝' => 'handshake',
        '🧮' => 'calculator',
        '🔭' => 'telescope',
        '📐' => 'pencil',
        '✏️' => 'pencil',
        '⭐' => 'star',
        '🌟' => 'star',
        '✨' => 'sparkle',
        '🔔' => 'bell',
        '📅' => 'calendar',
        '📣' => 'megaphone',
        '📢' => 'megaphone',
        '📞' => 'phone',
        '☎️' => 'phone',
        '✉️' => 'mail',
        '📍' => 'map-pin',
        '❤️' => 'heart',
        '💡' => 'lightbulb',
        '🛡️' => 'shield-check',
        '📷' => 'camera',
        '☀️' => 'sun',
        '🏠' => 'home',
        '⚡' => 'zap',
        '🚩' => 'flag',
        '✅' => 'check-circle',
        '☑️' => 'check-circle',
    ];

    /** @return array<int, string> all icon names (for admin pickers) */
    public static function names(): array
    {
        return array_keys(self::ICONS);
    }

    public static function has(string $name): bool
    {
        return isset(self::ICONS[$name]);
    }

    /** Inline SVG for a known icon name, or null. */
    public static function svg(string $name, int $size = 24, string $class = ''): ?string
    {
        $inner = self::ICONS[$name] ?? null;
        if ($inner === null) {
            return null;
        }
        $cls = $class !== '' ? ' class="'.e($class).'"' : '';

        return '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" width="'.$size.'" height="'.$size.'"'
            .' fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"'
            .' aria-hidden="true"'.$cls.'>'.$inner.'</svg>';
    }

    /**
     * Render any stored icon value — icon name, emoji, or HTML-entity emoji.
     * Unknown values fall back to the escaped raw value (legacy behaviour),
     * or to $fallback icon when the value is empty.
     */
    public static function render(?string $value, string $fallback = 'star', int $size = 24, string $class = ''): HtmlString
    {
        $value = trim((string) $value);

        if ($value === '') {
            return new HtmlString(self::svg($fallback, $size, $class) ?? '');
        }

        if (self::has($value)) {
            return new HtmlString((string) self::svg($value, $size, $class));
        }

        // Legacy values may be raw emoji or HTML entities like &#128218;
        $decoded = trim(html_entity_decode($value, ENT_QUOTES | ENT_HTML5, 'UTF-8'));
        $mapped = self::EMOJI_MAP[$decoded] ?? self::EMOJI_MAP[str_replace("\u{FE0F}", '', $decoded)] ?? null;
        if ($mapped !== null) {
            return new HtmlString((string) self::svg($mapped, $size, $class));
        }

        return new HtmlString(e($decoded));
    }
}
