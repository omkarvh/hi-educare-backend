<?php

namespace App\Providers;

use App\Support\AdminUiSettings;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Config;

class AdminLTEConfigServiceProvider extends ServiceProvider
{
    /**
     * Register services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap services.
     */
    public function boot(): void
    {
        try {
            // Cached `admin_%` settings bag (shared with page.blade.php theme block).
            $settings = AdminUiSettings::all();

            if (empty($settings)) {
                return;
            }

            // 1. Sidebar Theme & Accents
            if (isset($settings['admin_sidebar_theme'])) {
                $sidebarTheme = $settings['admin_sidebar_theme'];
                $accent = $settings['admin_sidebar_accent'] ?? 'primary';
                
                if (in_array($sidebarTheme, ['light', 'dark'])) {
                    $themeClass = $sidebarTheme === 'light' ? 'sidebar-light-' : 'sidebar-dark-';
                    Config::set('adminlte.classes_sidebar', $themeClass . $accent . ' elevation-4');
                } else {
                    // Solid legacy themes render with a `bg-<theme>` background. Bright
                    // backgrounds need a light sidebar (dark text) or the auto white text
                    // is unreadable — e.g. white-on-lightblue/teal/lime looked washed out.
                    $isBright = in_array($sidebarTheme, ['warning', 'light', 'white', 'lightblue', 'teal', 'lime', 'olive', 'orange']);
                    $themeClass = $isBright ? 'sidebar-light-' : 'sidebar-dark-';
                    Config::set('adminlte.classes_sidebar', $themeClass . $accent . ' bg-' . $sidebarTheme . ' elevation-4');
                    // Sync brand-link background to match the solid sidebar explicitly
                    Config::set('adminlte.classes_brand', 'bg-' . $sidebarTheme);
                }
            }

            // 2. Sidebar Layout Options
            Config::set('adminlte.layout_fixed_sidebar', (bool)($settings['admin_sidebar_fixed'] ?? true));
            Config::set('adminlte.sidebar_mini', ($settings['admin_sidebar_mini'] ?? '1') === '1' ? 'lg' : false);
            Config::set('adminlte.sidebar_collapse', ($settings['admin_sidebar_collapse'] ?? '0') === '1');

            // 3. Navbar Options
            if (isset($settings['admin_navbar_variant'])) {
                $variant = $settings['admin_navbar_variant'];
                $isDark = str_contains($variant, 'dark') || str_contains($variant, 'primary') || str_contains($variant, 'info') || str_contains($variant, 'success') || str_contains($variant, 'danger');

                $navbarClass = 'navbar-' . ($isDark ? 'dark' : 'light');
                if ($variant !== 'white') {
                    $navbarClass .= ' navbar-' . $variant;
                } else {
                    $navbarClass .= ' navbar-white';
                }

                Config::set('adminlte.classes_topnav', $navbarClass . ' navbar-expand');
            }

            Config::set('adminlte.layout_fixed_navbar', (bool)($settings['admin_navbar_fixed'] ?? true));

            // 4. Global Dark Mode
            Config::set('adminlte.layout_dark_mode', ($settings['admin_layout_dark_mode'] ?? '0') === '1');
        } catch (\Exception $e) {
            // Silently fail if something goes wrong to avoid breaking the app
        }
    }
}
