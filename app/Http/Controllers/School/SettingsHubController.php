<?php

namespace App\Http\Controllers\School;

use App\Http\Controllers\Controller;
use App\Models\Certificate;
use App\Models\Gateway;
use App\Models\Setting as PlatformSetting;
use App\Services\GatewayRegistry;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

/**
 * School Settings Command Center.
 *
 * Renders the immersive ~80% slide-in "command center" drawer that groups the
 * many school-admin settings surfaces in one place (mirrors the superadmin
 * SettingsHubController). Sections are declared in config/school_settings_hub.php;
 * native ones are loaded here as AJAX partials, link ones are rendered as docs
 * cards by the shell.
 *
 * The whole surface is school-admin-only (guarded where the shell is injected
 * and by the settings.school.manage permission on the routes). No new save
 * logic lives here — native panels (Phase 2) post to the existing school
 * settings endpoints (settings.update, etc.).
 */
class SettingsHubController extends Controller
{
    /**
     * Standalone landing for deep-links (e.g. /school/settings-hub). The shell
     * is already injected on every school page by the layout, so this just
     * ensures the drawer opens (the shell reads the URL hash on load).
     */
    public function index()
    {
        return view('school.settings-hub.index');
    }

    /**
     * Return the native panel partial for a section (AJAX only), mirroring the
     * superadmin SettingsHubController@section. Currently every section is
     * `link` mode, so this stays inert until Phase 2 adds native panels.
     */
    public function section(Request $request, string $key)
    {
        $section = $this->findSection($key);

        if (!$section || ($section['mode'] ?? 'link') !== 'native') {
            abort(404);
        }

        if (!$request->ajax()) {
            return isset($section['open_route'])
                ? redirect()->route($section['open_route'])
                : redirect()->route('school.settings-hub.index', [], false);
        }

        // Reused existing settings tab partial.
        if (!empty($section['partial'])) {
            return view('school.settings-hub.sections._reused', [
                'section' => $section,
                'partial' => $section['partial'],
                'school'  => auth()->user()->school,
            ]);
        }

        // Purpose-built native panel.
        return view('school.settings-hub.sections.' . $section['view'], array_merge([
            'section' => $section,
            'school'  => auth()->user()->school,
        ], $this->dataFor($key)));
    }

    /**
     * Extra view data each native panel needs — replicates the slices the full
     * settings page (SettingController@index) provides, so the panels render
     * identically inside the drawer.
     */
    private function dataFor(string $key): array
    {
        $school = auth()->user()->school;

        switch ($key) {
            case 'profile':
                return [
                    'countries' => config('countries'),
                ];

            case 'finance':
                return [
                    'currencies'          => config('currencies'),
                    'availableThemes'     => $this->availableThemes(),
                    'feeReceiptTemplates' => Certificate::where('school_id', $school->id)
                        ->where(function ($q) {
                            $q->where('type', 'fee_receipt')->orWhere('name', 'like', '%receipt%');
                        })->get(),
                ];

            case 'gate_pass':
                return [
                    // settingsOrDefault, not settingsFor: opening a settings drawer must
                    // not create rows as a side effect of being looked at.
                    'gatePass' => app(\App\Services\GatePass\GatePassDefaultsService::class)
                        ->settingsOrDefault((int) $school->id),
                    'consentModes' => \App\Models\GatePassSetting::CONSENT_MODES,
                ];

            case 'security':
                return [
                    'isOtpFeatureEnabled' => Cache::remember('platform_setting_otp_enabled', 3600, function () {
                        return PlatformSetting::where('key', 'otp_enabled_for_schools')->value('value') == '1';
                    }),
                ];

            case 'terminology':
                return [
                    'presets' => \App\Services\TerminologyService::PRESETS,
                    'terms'   => is_array($school->branding['terms'] ?? null) ? $school->branding['terms'] : [],
                    // Mirrors the OTP pattern above: the panel tells the school
                    // plainly when the platform master switch is still off, so a
                    // save never looks like it silently did nothing.
                    'isTerminologyEnabled' => Cache::remember('platform_setting_terminology_enabled', 3600, function () {
                        return PlatformSetting::where('key', 'terminology_enabled')->value('value') == '1';
                    }),
                ];

            case 'gateways':
                $available = Gateway::where('type', 'payment')->where('is_active', true)->get();
                $schemas = [];
                foreach ($available as $g) {
                    $schemas[$g->id] = GatewayRegistry::schemaFor($g->name);
                }
                return [
                    'availableGateways' => $available,
                    'schoolGateway'     => $school->gateways()->where('gateways.type', 'payment')->first(),
                    'gatewaySchemas'    => $schemas,
                ];

            default:
                return [];
        }
    }

    /**
     * The dashboard themes the platform allows schools to pick, keyed => label.
     * Mirrors SettingController@index.
     */
    private function availableThemes(): array
    {
        return \App\Support\DashboardThemes::allowed();
    }

    /**
     * Locate a section config by slug across all groups.
     */
    private function findSection(string $key): ?array
    {
        foreach (config('school_settings_hub.groups', []) as $group) {
            if (isset($group['sections'][$key])) {
                return $group['sections'][$key];
            }
        }

        return null;
    }
}
