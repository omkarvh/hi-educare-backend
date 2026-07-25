<?php

declare(strict_types=1);

if (!function_exists('sw_url')) {
    /**
     * URL for an internal link on the public school website.
     *
     * On a custom domain the site lives at the root, so '/about' resolves as-is.
     * On the /sw2/{slug} preview the controller binds 'school-website.base' and
     * every internal link stays inside the preview (fixes nav 404s there).
     * External URLs (http…), mailto:, tel: and #anchors pass through untouched.
     */
    function sw_url(?string $path = ''): string
    {
        $path = trim((string) $path);

        if (preg_match('#^(https?:)?//#i', $path)
            || str_starts_with($path, 'mailto:')
            || str_starts_with($path, 'tel:')
            || str_starts_with($path, '#')) {
            return $path;
        }

        $base = app()->bound('school-website.base') ? (string) app('school-website.base') : '';

        if ($path === '' || $path === '/') {
            return url($base !== '' ? $base : '/');
        }

        return url($base.'/'.ltrim($path, '/'));
    }
}

if (!function_exists('school_website_uses_builder')) {
    /**
     * Whether a school's live domain should render the NEW section-builder site
     * instead of the legacy landing-page renderer. Per-school opt-in cutover:
     * requires an enabled builder-mode Config AND a published "home" page —
     * both strong, intentional signals, so a school merely exploring the
     * builder (no published home) keeps its legacy site. Falls back to legacy
     * everywhere this returns false, so no existing school site breaks.
     */
    function school_website_uses_builder(\App\Models\School $school): bool
    {
        $hasBuilderConfig = \App\Models\SchoolWebsite\Config::withoutGlobalScopes()
            ->where('school_id', $school->id)
            ->where('is_enabled', true)
            ->where('website_mode', 'builder')
            ->exists();

        if (!$hasBuilderConfig) {
            return false;
        }

        return \App\Models\SchoolWebsite\Page::withoutGlobalScopes()
            ->where('school_id', $school->id)
            ->where('type', 'home')
            ->where('is_published', true)
            ->exists();
    }
}

if (!function_exists('sw_enquiry_url')) {
    /**
     * POST endpoint for the public enquiry form — the slug route on the /sw2
     * preview, the domain-root route on a real school domain.
     */
    function sw_enquiry_url(\App\Models\School $school): string
    {
        if (app()->bound('school-website.base')) {
            return route('school.website.enquiry.slug', $school->slug);
        }

        return \Illuminate\Support\Facades\Route::has('school.website.enquiry')
            ? route('school.website.enquiry')
            : url('/enquiry');
    }
}
