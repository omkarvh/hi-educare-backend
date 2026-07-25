<?php

namespace App\Support;

use App\Models\Setting as PlatformSetting;

/**
 * Single source of truth for the dashboard design theme catalog.
 *
 * The same key => label map was previously duplicated in
 * School\SettingController and School\SettingsHubController; the live theme
 * switcher (session preview) needs it too, so it now lives here.
 */
class DashboardThemes
{
    public const ALL = [
        'classic'          => 'Classic Dashboard (Legacy)',
        'modern'           => 'Action V2 (Clean)',
        'modern_colorful'  => 'Action V2 (Colorful)',
        'modern_v3'        => 'Action V3 (Smart Auto-Arrange) ✨',
        'macos'            => 'Mac OS Style (Informative & Active) 🍎',
        'analytics'        => 'Futuristic Command Center (Extreme Data) 🚀',
        'analytics_light'  => 'Analytics Pro (Light & Colorful) 📊',
        'executive_pro'    => 'Executive Pro (All-in-One Premium) ✦',
        'executive_pro_x'  => 'Executive Pro X (All-in-One Command Suite) ✦✦',
        'command_warm'     => 'Command Center (Warm ERP) 🟠',
    ];

    /** Fallback when the superadmin has never saved an allow-list. */
    public const DEFAULT_ALLOWED = [
        'classic', 'modern', 'modern_colorful', 'modern_v3', 'macos', 'executive_pro', 'executive_pro_x', 'command_warm',
    ];

    /**
     * Themes the platform allows schools to use (superadmin allow-list applied),
     * keyed => label.
     */
    public static function allowed(): array
    {
        $allowedJson = PlatformSetting::where('key', 'allowed_dashboard_themes')->value('value');
        $allowedKeys = $allowedJson ? (json_decode($allowedJson, true) ?: self::DEFAULT_ALLOWED) : self::DEFAULT_ALLOWED;

        return array_intersect_key(self::ALL, array_flip($allowedKeys));
    }

    /**
     * Session key holding a temporary (per-login-session) theme preview that
     * overrides the school's saved dashboard_style without persisting anything.
     */
    public const PREVIEW_SESSION_KEY = 'dashboard_theme_preview';

    /**
     * The style that should actually render for this request: the session
     * preview when one is active, otherwise the school's saved default.
     */
    public static function activeStyle($school): string
    {
        $preview = session(self::PREVIEW_SESSION_KEY);

        if ($preview && array_key_exists($preview, self::ALL)) {
            return $preview;
        }

        return $school->dashboard_style ?? 'classic';
    }

    /** Whether a session preview (different from the saved default) is active. */
    public static function isPreviewing($school): bool
    {
        $preview = session(self::PREVIEW_SESSION_KEY);

        return $preview
            && array_key_exists($preview, self::ALL)
            && $preview !== ($school->dashboard_style ?? 'classic');
    }
}
