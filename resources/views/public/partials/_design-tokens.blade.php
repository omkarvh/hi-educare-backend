{{-- Design tokens for the public site — brand values from settings.
     Included by layouts/app_public AND the section preview shell so the
     admin preview shows exactly what the live site shows. --}}
<style>
    :root {
        @php
            $primaryColor = $navSettings['front_primary_color'] ?? '#f26a0f';
            $secondaryColor = $navSettings['front_secondary_color'] ?? '#6c757d';

            $hex2rgb = function ($hex) {
                $hex = str_replace('#', '', $hex);
                if (strlen($hex) == 3) {
                    $r = hexdec(str_repeat(substr($hex, 0, 1), 2));
                    $g = hexdec(str_repeat(substr($hex, 1, 1), 2));
                    $b = hexdec(str_repeat(substr($hex, 2, 1), 2));
                } else {
                    $r = hexdec(substr($hex, 0, 2));
                    $g = hexdec(substr($hex, 2, 2));
                    $b = hexdec(substr($hex, 4, 2));
                }
                return "$r, $g, $b";
            };

            $primaryRgb = $hex2rgb($primaryColor);
            $secondaryRgb = $hex2rgb($secondaryColor);

            $navBg = $navSettings['front_nav_bg_color'] ?? '#ffffff';
            $navText = $navSettings['front_nav_text_color'] ?? '#333333';
            $footerBg = $navSettings['front_footer_bg_color'] ?? '#1a1a2e';
            $footerText = $navSettings['front_footer_text_color'] ?? '#cbd5e0';
            $fontPair = \App\Landing\FontPairs::get($navSettings['front_font_pair'] ?? null);
        @endphp
        /* Fonts — curated pair from settings */
        --font-head: {{ $fontPair['head'] }};
        --font-body: {{ $fontPair['body'] }};
        /* Brand — from settings, never literal */
        --primary: {{ $primaryColor }};
        --primary-rgb: {{ $primaryRgb }};
        --secondary: {{ $secondaryColor }};
        --p-soft: rgba({{ $primaryRgb }}, .08);
        --p-border: rgba({{ $primaryRgb }}, .20);
        --grad: linear-gradient(135deg, {{ $primaryColor }}, {{ $secondaryColor }});

        /* Frame colors — from Appearance settings */
        --nav-bg: {{ $navBg }};
        --nav-text: {{ $navText }};
        --footer-bg: {{ $footerBg }};
        --footer-text: {{ $footerText }};

        /* Neutrals — the only hardcoded colors allowed */
        --dark: #1a1a2e;
        --text: #2d2d2d;
        --muted: #6b7280;
        --border: #e5e7eb;
        --bg-soft: #fcf9f7;
        --ok: #16a34a;
        --err: #b91c1c;

        /* Shape & rhythm */
        --r-card: 18px;
        --r-btn: 14px;
        --r-chip: 12px;
        --r-pill: 999px;
        --shadow-card: 0 1px 3px rgba(26, 26, 46, .04);
        --shadow-pop: 0 8px 24px rgba(0, 0, 0, .06);
        --sect-pad: clamp(3.5rem, 8vh, 6rem);

        /* Back-compat aliases (existing sections read these) */
        --primary-color: {{ $primaryColor }};
        --secondary-color: {{ $secondaryColor }};

        /* Bootstrap overrides */
        --bs-primary: {{ $primaryColor }};
        --bs-primary-rgb: {{ $primaryRgb }};
        --bs-secondary: {{ $secondaryColor }};
        --bs-secondary-rgb: {{ $secondaryRgb }};
        --bs-link-color: {{ $primaryColor }};
        --bs-link-hover-color: {{ $primaryColor }};
    }
</style>
