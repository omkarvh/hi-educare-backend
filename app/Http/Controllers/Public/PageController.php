<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Page;
use App\Models\MenuItem;
use Illuminate\Http\Request;

class PageController extends Controller
{
    /**
     * Handle the incoming request.
     */
    public function show($slug)
    {
        // On a live school-builder domain this catch-all is the only root-level
        // route a generic builder page (e.g. /about, /academics) can land on, so
        // resolve it as a builder page first. Only delegate when the builder is
        // live AND a matching published page exists; otherwise fall through to
        // the central SaaS CMS behaviour untouched.
        if (config('app.is_school_domain')
            && ($school = config('app.current_school'))
            && school_website_uses_builder($school)) {
            $isBuilderPage = \App\Models\SchoolWebsite\Page::withoutGlobalScopes()
                ->where('school_id', $school->id)
                ->where('slug', $slug)
                ->where('is_published', true)
                ->exists();

            if ($isBuilderPage) {
                return app(\App\Http\Controllers\Public\SchoolWebsiteBuilderController::class)->page($slug);
            }
        }

        // Find published page by slug
        $page = Page::where('slug', $slug)->where('is_published', true)->firstOrFail();

        // Fetch menu items for the navigation bar (same as HomeController)
        $menuItems = MenuItem::where('is_visible', true)->orderBy('order')->get();

        return view('pages.show', compact('page', 'menuItems'));
    }
}
