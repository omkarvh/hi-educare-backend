<?php
namespace App\Http\Controllers;

use App\Models\LandingPageSection;
use App\Models\LandingPageFullTemplate;
use App\Models\MenuItem; // <-- Import MenuItem
use App\Models\Plan;
use App\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Blade;

class HomeController extends Controller
{
    public function index()
    {
        // =========================================================================
        // SCHOOL WEBSITE: If accessed via a custom domain with landing page enabled,
        // delegate to the SchoolWebsiteController.
        // Requires app.is_school_domain (set only by IdentifySchoolByDomain), NOT
        // just app.current_school — that is also set for any logged-in school user
        // by ApplySchoolSmtp, and the central SaaS landing page must never switch
        // to a school website just because a school user is logged in.
        // =========================================================================
        if (config('app.is_school_domain') && config('app.current_school')) {
            // Per-school cutover to the new section-builder website. Serve the
            // NEW builder ONLY when the school has explicitly enabled it (enabled
            // builder-mode config + a published home page). Everyone else falls
            // back to the legacy renderer, so no existing school site breaks.
            if (school_website_uses_builder(config('app.current_school'))) {
                return app(\App\Http\Controllers\Public\SchoolWebsiteBuilderController::class)->index();
            }

            return app(\App\Http\Controllers\Public\SchoolWebsiteController::class)->index();
        }

        // Check Landing Page Status
        if (Setting::where('key', 'disable_landing_page')->value('value')) {
            return redirect()->route('login');
        }

        // =========================================================================
        // FULL TEMPLATE MODE: If a custom HTML template is active, render it
        // instead of the section-based welcome.blade.php.
        // =========================================================================
        $landingMode = Setting::where('key', 'landing_page_mode')->value('value') ?? 'sections';
        if ($landingMode === 'template') {
            $template = LandingPageFullTemplate::active()->first();
            if ($template) {
                $isAuthenticated = auth()->check();
                
                $replacements = [
                    '{{ $loginUrl }}' => route('login'),
                    '{{ $registerUrl }}' => route('register'),
                    '{{ $dashboardUrl }}' => url('/dashboard'),
                    '{{ $appName }}' => config('app.name'),
                    '{{ $appUrl }}' => url('/'),
                    '{{ $authUrl }}' => $isAuthenticated ? url('/dashboard') : route('login'),
                    '{{ $authText }}' => $isAuthenticated ? 'Dashboard' : 'Sign In',
                ];
                
                $renderedHtml = $template->html_content;
                
                // 1. Process conditionals
                if ($isAuthenticated) {
                    $renderedHtml = preg_replace('/\[if_logged_in\](.*?)\[\/if_logged_in\]/s', '$1', $renderedHtml);
                    $renderedHtml = preg_replace('/\[if_guest\].*?\[\/if_guest\]/s', '', $renderedHtml);
                } else {
                    $renderedHtml = preg_replace('/\[if_guest\](.*?)\[\/if_guest\]/s', '$1', $renderedHtml);
                    $renderedHtml = preg_replace('/\[if_logged_in\].*?\[\/if_logged_in\]/s', '', $renderedHtml);
                }

                // 2. Process variables
                $renderedHtml = str_replace(array_keys($replacements), array_values($replacements), $renderedHtml);

                return response($renderedHtml);
            }
        }

        // =========================================================================
        // SECTION BUILDER MODE (Default): Render the dynamic section-based page.
        // =========================================================================
        $sections = LandingPageSection::where('is_visible', true)->orderBy('order')->get();
        $plans = Plan::all();

        // $menuItems / $navSettings come from the View::composer in
        // AppServiceProvider — fetching them here too would be dead code
        // (the composer fires after the controller and overwrites them).
        return view('welcome', compact('sections', 'plans'));
    }
}