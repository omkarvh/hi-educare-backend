<?php

declare(strict_types=1);

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\GalleryAlbum;
use Illuminate\Contracts\Support\Responsable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Response;
use Illuminate\View\View;

/**
 * Custom-domain listing routes (/notices, /events, /gallery) route through here
 * so each school gets the NEW section-builder page when it has opted in
 * (school_website_uses_builder) and the LEGACY page otherwise. Keeps a school's
 * subpages visually consistent with whichever homepage its domain now serves.
 */
class SchoolWebsiteDispatchController extends Controller
{
    /** The school for the current custom-domain request, or null. */
    private function currentSchool(): ?\App\Models\School
    {
        return config('app.is_school_domain') ? config('app.current_school') : null;
    }

    private function usesBuilder(): bool
    {
        $school = $this->currentSchool();

        return $school !== null && school_website_uses_builder($school);
    }

    public function notices(): View|RedirectResponse|Response|Responsable
    {
        return $this->usesBuilder()
            ? app(SchoolWebsiteBuilderController::class)->notices()
            : app(SchoolWebsiteController::class)->notices();
    }

    /**
     * Single-notice page. Only the builder site has one; a legacy-site domain
     * falls back to its listing rather than 404ing on a shared URL shape.
     */
    public function notice(int $notice): View|RedirectResponse|Response|Responsable
    {
        return $this->usesBuilder()
            ? app(SchoolWebsiteBuilderController::class)->notice($notice)
            : redirect()->route('school.website.notices');
    }

    public function events(): View|RedirectResponse|Response|Responsable
    {
        return $this->usesBuilder()
            ? app(SchoolWebsiteBuilderController::class)->events()
            : app(SchoolWebsiteController::class)->events();
    }

    public function gallery(): View|RedirectResponse|Response|Responsable
    {
        return $this->usesBuilder()
            ? app(SchoolWebsiteBuilderController::class)->gallery()
            : app(SchoolWebsiteController::class)->gallery();
    }

    public function galleryAlbum(GalleryAlbum $album): View|RedirectResponse|Response|Responsable
    {
        // Legacy takes the bound model; builder resolves by id (school-scoped).
        return $this->usesBuilder()
            ? app(SchoolWebsiteBuilderController::class)->galleryAlbum($album->id)
            : app(SchoolWebsiteController::class)->galleryAlbum($album);
    }
}
