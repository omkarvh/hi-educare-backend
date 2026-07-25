<?php

namespace App\Http\Controllers\School;

use App\Http\Controllers\Controller;
use App\Models\LandingPageTemplate;
use App\Models\SchoolLandingConfig;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

class LandingPageController extends Controller
{
    /**
     * Display the landing page configuration panel.
     */
    public function index()
    {
        $school = Auth::user()->school;
        $config = $school->landingConfig ?? new SchoolLandingConfig();
        $templates = LandingPageTemplate::active()->orderBy('name')->get();

        $builderLive = \App\Models\SchoolWebsite\Config::withoutGlobalScopes()
            ->where('school_id', $school->id)
            ->where('is_enabled', true)
            ->where('website_mode', 'builder')
            ->exists();

        return view('school.landing-page.index', compact('school', 'config', 'templates', 'builderLive'));
    }

    /**
     * Save the landing page configuration.
     */
    public function update(Request $request)
    {
        $school = Auth::user()->school;

        $validated = $request->validate([
            'is_enabled'                => 'nullable',
            'landing_page_template_id'  => 'nullable|exists:landing_page_templates,id',

            // Colors
            'color_primary'   => 'nullable|string|max:7',
            'color_secondary' => 'nullable|string|max:7',
            'color_accent'    => 'nullable|string|max:7',
            'color_bg_mode'   => 'nullable|in:light,dark',
            'color_preset_index' => 'nullable|integer',

            // Hero
            'hero_title'    => 'nullable|string|max:255',
            'hero_subtitle' => 'nullable|string|max:1000',
            'hero_image'    => 'nullable|image|mimes:png,jpg,jpeg,webp|max:4096',

            // About
            'about_content' => 'nullable|string|max:5000',

            // Sections
            'sections_order' => 'nullable|json',

            // Custom CSS
            'custom_css' => 'nullable|string|max:10000',

            // Tracking Scripts
            'header_scripts' => 'nullable|string|max:10000',
            'footer_scripts' => 'nullable|string|max:10000',

            // SEO
            'meta_title'       => 'nullable|string|max:255',
            'meta_description' => 'nullable|string|max:500',
            'meta_keywords'    => 'nullable|string|max:500',
            'og_image'         => 'nullable|image|mimes:png,jpg,jpeg,webp|max:2048',

            // Social Links
            'social_facebook'  => 'nullable|url|max:500',
            'social_twitter'   => 'nullable|url|max:500',
            'social_instagram' => 'nullable|url|max:500',
            'social_youtube'   => 'nullable|url|max:500',
            'social_linkedin'  => 'nullable|url|max:500',
            'social_whatsapp'  => 'nullable|string|max:20',
        ]);

        $config = $school->landingConfig ?? new SchoolLandingConfig(['school_id' => $school->id]);

        // Toggle
        $config->is_enabled = $request->boolean('is_enabled');

        // Template
        $config->landing_page_template_id = $validated['landing_page_template_id'] ?? null;

        // Color scheme
        $config->color_scheme = [
            'primary'   => $validated['color_primary'] ?? null,
            'secondary' => $validated['color_secondary'] ?? null,
            'accent'    => $validated['color_accent'] ?? null,
            'bg_mode'   => $validated['color_bg_mode'] ?? 'light',
        ];

        // Hero
        $config->hero_title = $validated['hero_title'] ?? null;
        $config->hero_subtitle = $validated['hero_subtitle'] ?? null;

        if ($request->hasFile('hero_image')) {
            if ($config->hero_image) {
                Storage::disk('public')->delete($config->hero_image);
            }
            $config->hero_image = $request->file('hero_image')->store('school-website/hero', 'public');
        }

        // About
        $config->about_content = $validated['about_content'] ?? null;

        // Sections order
        $config->sections_order = json_decode($validated['sections_order'] ?? 'null', true);

        // Custom CSS & Scripts
        $config->custom_css = $validated['custom_css'] ?? null;
        $config->header_scripts = $validated['header_scripts'] ?? null;
        $config->footer_scripts = $validated['footer_scripts'] ?? null;

        // SEO
        $config->meta_title = $validated['meta_title'] ?? null;
        $config->meta_description = $validated['meta_description'] ?? null;
        $config->meta_keywords = $validated['meta_keywords'] ?? null;

        if ($request->hasFile('og_image')) {
            if ($config->og_image) {
                Storage::disk('public')->delete($config->og_image);
            }
            $config->og_image = $request->file('og_image')->store('school-website/seo', 'public');
        }

        // Social links
        $config->social_links = array_filter([
            'facebook'  => $validated['social_facebook'] ?? null,
            'twitter'   => $validated['social_twitter'] ?? null,
            'instagram' => $validated['social_instagram'] ?? null,
            'youtube'   => $validated['social_youtube'] ?? null,
            'linkedin'  => $validated['social_linkedin'] ?? null,
            'whatsapp'  => $validated['social_whatsapp'] ?? null,
        ]);

        $config->save();

        // Only one website system may be live at a time. Enabling the legacy
        // Full-HTML site switches the school off the new builder (last toggle wins).
        if ($config->is_enabled) {
            \App\Models\SchoolWebsite\Config::withoutGlobalScopes()
                ->where('school_id', $school->id)
                ->update(['is_enabled' => false]);
        }

        return redirect()->back()->with('success', 'School website settings saved successfully!');
    }

    /**
     * AJAX hero image upload.
     */
    public function uploadHeroImage(Request $request)
    {
        $request->validate(['hero_image' => 'required|image|mimes:png,jpg,jpeg,webp|max:4096']);

        $school = Auth::user()->school;
        $config = $school->landingConfig;

        if ($config && $config->hero_image) {
            Storage::disk('public')->delete($config->hero_image);
        }

        $path = $request->file('hero_image')->store('school-website/hero', 'public');

        if ($config) {
            $config->update(['hero_image' => $path]);
        }

        return response()->json([
            'status' => 'success',
            'url'    => Storage::disk('public')->url($path),
            'path'   => $path,
        ]);
    }
}
