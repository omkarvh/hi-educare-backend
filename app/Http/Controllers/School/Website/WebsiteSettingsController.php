<?php

declare(strict_types=1);

namespace App\Http\Controllers\School\Website;

use App\Http\Controllers\Controller;
use App\Models\SchoolWebsite\Config;
use App\Services\SchoolWebsite\FontPairings;
use App\Services\SchoolWebsite\Palettes;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class WebsiteSettingsController extends Controller
{
    /** @var array<string, string> header style key => label */
    private const HEADER_STYLES = [
        'classic'       => 'Classic',
        'centered'      => 'Centered',
        'institutional' => 'Institutional',
        'compact'       => 'Compact',
    ];

    /** @var array<string, string> footer style key => label */
    private const FOOTER_STYLES = [
        'columns'  => 'Columns',
        'centered' => 'Centered',
        'detailed' => 'Detailed + Map',
        'minimal'  => 'Minimal',
    ];

    public function edit(): View
    {
        $school = Auth::user()->school;
        $config = Config::firstOrNew(['school_id' => $school->id]);

        $colors = $config->color_scheme ?? [];
        $currentPalette = Palettes::match($colors['primary'] ?? null, $colors['secondary'] ?? null, $colors['accent'] ?? null);

        $legacyLive = \App\Models\SchoolLandingConfig::withoutGlobalScopes()
            ->where('school_id', $school->id)
            ->where('is_enabled', true)
            ->exists();

        return view('school.website.settings.general', [
            'school'         => $school,
            'config'         => $config,
            'legacyLive'     => $legacyLive,
            'palettes'       => Palettes::all(),
            'currentPalette' => $currentPalette,
            'pairings'       => FontPairings::all(),
            'currentPairing' => data_get($config->typography, 'pairing', 'academic'),
            'headerStyles'   => self::HEADER_STYLES,
            'currentHeaderStyle' => data_get($config->header_config, 'style', 'classic'),
            'footerStyles'   => self::FOOTER_STYLES,
            'currentFooterStyle' => data_get($config->footer_config, 'style', 'columns'),
            'currentLogoMode' => data_get($config->header_config, 'logo_mode', 'logo'),
            'logoPreviews'   => [
                'logo'    => $school->logo ? \App\Support\Media::url($school->logo) : null,
                'favicon' => ($config->favicon ?: $school->favicon) ? \App\Support\Media::url($config->favicon ?: $school->favicon) : null,
                'custom'  => data_get($config->header_config, 'logo') ? \App\Support\Media::url(data_get($config->header_config, 'logo')) : null,
            ],
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'is_enabled'      => 'nullable|boolean',
            'website_mode'    => 'required|in:builder,template',
            'palette'         => 'nullable|string|max:40',
            'primary'         => 'nullable|string|max:9',
            'secondary'       => 'nullable|string|max:9',
            'accent'          => 'nullable|string|max:9',
            'bg_mode'         => 'required|in:light,dark',
            'typography_pairing' => 'required|in:' . implode(',', array_keys(FontPairings::all())),
            'header_style'    => 'required|in:' . implode(',', array_keys(self::HEADER_STYLES)),
            'logo_mode'       => 'required|in:logo,favicon,custom,none',
            'website_logo'    => 'nullable|image|mimes:png,jpg,jpeg,webp,svg|max:2048',
            'affiliation'     => 'nullable|string|max:80',
            'header_cta_text' => 'nullable|string|max:40',
            'header_cta_link' => 'nullable|string|max:255',
            'header_cta_show' => 'nullable|boolean',
            'header_login_show'  => 'nullable|boolean',
            'header_login_label' => 'nullable|string|max:40',
            'topbar_phone'       => 'nullable|string|max:40',
            'topbar_email'       => 'nullable|string|max:120',
            'enquiry_mode'    => 'required|in:off,inline,floating',
            'footer_style'    => 'required|in:' . implode(',', array_keys(self::FOOTER_STYLES)),
            'footer_about'    => 'nullable|string|max:1000',
            'custom_css'      => 'nullable|string|max:20000',
            'facebook'        => 'nullable|string|max:255',
            'instagram'       => 'nullable|string|max:255',
            'youtube'         => 'nullable|string|max:255',
            'twitter'         => 'nullable|string|max:255',
            // SEO defaults
            'meta_title'       => 'nullable|string|max:255',
            'meta_description' => 'nullable|string|max:500',
            'meta_keywords'    => 'nullable|string|max:255',
            'og_image'         => 'nullable|image|mimes:png,jpg,jpeg,webp|max:2048',
            // Tracking & scripts (raw code, injected verbatim into the public page)
            'header_scripts'   => 'nullable|string|max:20000',
            'footer_scripts'   => 'nullable|string|max:20000',
        ]);

        $school = Auth::user()->school;
        $config = Config::firstOrNew(['school_id' => $school->id]);
        $config->school_id = $school->id;

        $config->is_enabled = (bool) ($data['is_enabled'] ?? false);
        $config->website_mode = $data['website_mode'];

        // A curated preset wins over the raw pickers ("custom" = use pickers).
        $preset = Palettes::find($data['palette'] ?? null);
        $config->color_scheme = [
            'primary'   => $preset['primary'] ?? $data['primary'] ?? '#1a56db',
            'secondary' => $preset['secondary'] ?? $data['secondary'] ?? '#1e3a5f',
            'accent'    => $preset['accent'] ?? $data['accent'] ?? '#f59e0b',
            'bg_mode'   => $data['bg_mode'],
        ];
        $config->typography = ['pairing' => $data['typography_pairing']];

        $headerConfig = $config->header_config ?? [];
        $headerConfig['style'] = $data['header_style'];
        $headerConfig['logo_mode'] = $data['logo_mode'];
        if ($request->hasFile('website_logo')) {
            $headerConfig['logo'] = $request->file('website_logo')->store('school-website/branding', 'public');
        }
        $headerConfig['affiliation'] = trim((string) ($data['affiliation'] ?? '')) ?: null;
        $headerConfig['cta'] = [
            'show' => (bool) ($data['header_cta_show'] ?? false),
            'text' => trim((string) ($data['header_cta_text'] ?? '')) ?: null,
            'link' => trim((string) ($data['header_cta_link'] ?? '')) ?: null,
        ];
        // Topbar "Admin Login" link — show/hide + custom label.
        $headerConfig['show_login'] = (bool) ($data['header_login_show'] ?? false);
        $headerConfig['login_label'] = trim((string) ($data['header_login_label'] ?? '')) ?: null;
        // Topbar contact overrides (blank = fall back to the school profile).
        $headerConfig['topbar_phone'] = trim((string) ($data['topbar_phone'] ?? '')) ?: null;
        $headerConfig['topbar_email'] = trim((string) ($data['topbar_email'] ?? '')) ?: null;
        $config->header_config = $headerConfig;

        $config->enquiry_mode = $data['enquiry_mode'];
        $config->footer_config = array_merge($config->footer_config ?? [], [
            'about' => $data['footer_about'] ?? null,
            'style' => $data['footer_style'],
        ]);
        $config->social_links = array_filter([
            'facebook'  => $data['facebook'] ?? null,
            'instagram' => $data['instagram'] ?? null,
            'youtube'   => $data['youtube'] ?? null,
            'twitter'   => $data['twitter'] ?? null,
        ]);
        $config->custom_css = $data['custom_css'] ?? null;

        // SEO defaults — keep any previously-uploaded OG image unless replaced.
        $seo = $config->seo_config ?? [];
        $seo['title'] = trim((string) ($data['meta_title'] ?? '')) ?: null;
        $seo['description'] = trim((string) ($data['meta_description'] ?? '')) ?: null;
        $seo['keywords'] = trim((string) ($data['meta_keywords'] ?? '')) ?: null;
        if ($request->hasFile('og_image')) {
            if (!empty($seo['og_image'])) {
                Storage::disk('public')->delete($seo['og_image']);
            }
            $seo['og_image'] = $request->file('og_image')->store('school-website/seo', 'public');
        }
        $config->seo_config = array_filter($seo, static fn ($v) => $v !== null && $v !== '');

        // Tracking scripts — stored raw and injected verbatim on the public site.
        $config->header_scripts = $data['header_scripts'] ?? null;
        $config->footer_scripts = $data['footer_scripts'] ?? null;
        $config->save();

        // Only one website system may be live at a time. Enabling the builder
        // switches the school off the legacy landing page (last toggle wins).
        if ($config->is_enabled) {
            \App\Models\SchoolLandingConfig::withoutGlobalScopes()
                ->where('school_id', $school->id)
                ->update(['is_enabled' => false]);
        }

        return redirect()->back()->with('success', 'Website settings saved.');
    }
}
