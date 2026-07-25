<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use Illuminate\Http\Request;

/**
 * Settings Command Center.
 *
 * Renders the immersive ~80% slide-in "command center" drawer that groups the
 * many superadmin settings surfaces in one place. Sections are declared in
 * config/settings_hub.php; native ones are loaded here as AJAX partials, link
 * ones are rendered as docs cards by the shell.
 *
 * No new save logic lives here — native panels post to the existing settings
 * endpoints (theme.update, settings.update, settings.branding.update).
 */
class SettingsHubController extends Controller
{
    /**
     * Standalone landing for deep-links (e.g. /superadmin/settings-hub).
     * The shell is already injected on every superadmin page by the layout, so
     * this just ensures the drawer opens (the shell reads the URL hash on load).
     */
    public function index()
    {
        return view('superadmin.settings-hub.index');
    }

    /**
     * Return the native panel partial for a section (AJAX only), mirroring the
     * gateway drawer pattern (GatewayController@show).
     */
    public function section(Request $request, string $key)
    {
        $section = $this->findSection($key);

        if (!$section || ($section['mode'] ?? 'link') !== 'native') {
            abort(404);
        }

        if (!$request->ajax()) {
            // Direct hit — bounce to the full page fallback if one is declared.
            return isset($section['open_route'])
                ? redirect()->route($section['open_route'])
                : redirect()->route('superadmin.settings-hub.index', [], false);
        }

        // Reused existing settings tab partial (e.g. superadmin.settings._tab_registration).
        // Pass the same data the original settings page provides so every tab renders
        // fully (e.g. _tab_payments iterates $currencies).
        if (!empty($section['partial'])) {
            return view('superadmin.settings-hub.sections._reused', [
                'section'    => $section,
                'partial'    => $section['partial'],
                'settings'   => Setting::all()->pluck('value', 'key')->toArray(),
                'currencies' => config('currencies'),
            ]);
        }

        // Purpose-built native panel.
        return view(
            'superadmin.settings-hub.sections.' . $section['view'],
            $this->dataFor($key)
        );
    }

    /**
     * Locate a section config by slug across all groups.
     */
    private function findSection(string $key): ?array
    {
        foreach (config('settings_hub.groups', []) as $group) {
            if (isset($group['sections'][$key])) {
                return $group['sections'][$key];
            }
        }

        return null;
    }

    /**
     * View data required by each native panel. Replicates the data the original
     * full-page controllers pass, so the panels render identically.
     */
    private function dataFor(string $key): array
    {
        switch ($key) {
            case 'appearance':
                return [
                    'currentTheme'  => Setting::where('key', 'admin_theme')->value('value') ?? 'default',
                    'adminSettings' => Setting::where('key', 'LIKE', 'admin_%')
                        ->orWhere('key', 'LIKE', 'front_%')
                        ->pluck('value', 'key'),
                ];

            case 'general':
                return [
                    'settings'   => Setting::all()->pluck('value', 'key')->toArray(),
                    'currencies' => config('currencies'),
                ];

            case 'branding':
                return [
                    'settings' => Setting::all()->pluck('value', 'key')->toArray(),
                ];

            case 'terminology':
                return [
                    'settings' => Setting::all()->pluck('value', 'key')->toArray(),
                    'presets'  => \App\Services\TerminologyService::PRESETS,
                    'schoolsWithOverride' => \App\Models\School::query()
                        ->whereNotNull('branding')
                        ->get(['id', 'name', 'branding'])
                        ->filter(fn ($s) => is_array($s->branding['terms'] ?? null))
                        ->values(),
                ];

            default:
                return [];
        }
    }
}
