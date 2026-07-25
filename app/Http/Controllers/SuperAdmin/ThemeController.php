<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use Illuminate\Http\Request;

class ThemeController extends Controller
{
    public function index()
    {
        $currentTheme = Setting::where('key', 'admin_theme')->value('value') ?? 'default';
        $frontSettings = Setting::whereIn('key', ['front_primary_color', 'front_secondary_color'])->pluck('value', 'key');

        $adminSettings = Setting::where('key', 'LIKE', 'admin_%')
            ->orWhere('key', 'LIKE', 'front_%')
            ->pluck('value', 'key');

        return view('superadmin.theme.index', compact('currentTheme', 'frontSettings', 'adminSettings'));
    }

    public function update(Request $request)
    {
        $request->validate([
            // Nullable: the Global Branding form doesn't carry the theme radios,
            // and must never re-save (or default) the panel theme as a side effect.
            'theme' => 'nullable|in:default,ocean,royal,custom',
            // AdminLTE Sidebar & Navbar Control Keys
            'admin_sidebar_theme' => 'nullable|string',
            'admin_sidebar_accent' => 'nullable|string',
            'admin_sidebar_fixed' => 'nullable|boolean',
            'admin_sidebar_mini' => 'nullable|boolean',
            'admin_sidebar_collapse' => 'nullable|boolean',
            'admin_navbar_variant' => 'nullable|string',
            'admin_navbar_fixed' => 'nullable|boolean',
            'admin_layout_dark_mode' => 'nullable|boolean',

            'custom_primary' => 'nullable|string',
            'custom_sidebar' => 'nullable|string',
            'front_primary' => 'nullable|string',
            'front_secondary' => 'nullable|string',
            // Platform-console accent (superadmin dashboards only). Strict hex:
            // the value is emitted into an inline style attribute.
            'platform_accent' => ['nullable', 'regex:/^#[0-9a-fA-F]{6}$/'],
        ]);

        // The page has TWO forms posting here: Global Branding (front colors +
        // platform accent) and Master Dashboard Aesthetics (theme + AdminLTE
        // controls). Each section below only runs when its own form's fields are
        // in the request — otherwise submitting one form wipes the other's keys
        // (the branding form once reset every sidebar/navbar setting to '0' and
        // nulled the custom colors, re-theming both panels as a side effect).
        $isAestheticsForm = $request->has('admin_sidebar_theme');

        // 1. Save Base Theme
        if ($request->filled('theme')) {
            Setting::updateOrCreate(['key' => 'admin_theme'], ['value' => $request->theme]);
        }

        // 2. Save AdminLTE Aesthetic Controls. Absent checkbox => '0', which is
        // why this whole block must be gated on the aesthetics form marker.
        if ($isAestheticsForm) {
            $adminLteSettings = [
                'admin_sidebar_theme',
                'admin_sidebar_accent',
                'admin_sidebar_fixed',
                'admin_sidebar_mini',
                'admin_sidebar_collapse',
                'admin_navbar_variant',
                'admin_navbar_fixed',
                'admin_layout_dark_mode'
            ];

            foreach ($adminLteSettings as $key) {
                Setting::updateOrCreate(
                    ['key' => $key],
                    ['value' => $request->has($key) ? $request->get($key) : '0']
                );
            }
        }

        // 3. Save Custom Colors if present
        if ($request->theme === 'custom' && $request->filled('custom_primary')) {
            Setting::updateOrCreate(['key' => 'admin_custom_primary'], ['value' => $request->custom_primary]);
            Setting::updateOrCreate(['key' => 'admin_custom_sidebar'], ['value' => $request->custom_sidebar]);
        }

        // 3b. Platform-console accent — keeps the superadmin dashboards visually
        // distinct from the school panel, whatever the school brand color is.
        if ($request->filled('platform_accent')) {
            Setting::updateOrCreate(['key' => 'admin_platform_accent'], ['value' => $request->platform_accent]);
        }

        // 4. Save Frontend Colors
        if ($request->has('front_primary')) {
            Setting::updateOrCreate(['key' => 'front_primary_color'], ['value' => $request->front_primary]);
        }
        if ($request->has('front_secondary')) {
            Setting::updateOrCreate(['key' => 'front_secondary_color'], ['value' => $request->front_secondary]);
        }

        // Bust the cached admin_% bag so sidebar/navbar/theme changes show at once.
        \App\Support\AdminUiSettings::forget();

        return redirect()->back()->with('success', 'Master Aesthetics & Theme Updated Successfully!');
    }
}
