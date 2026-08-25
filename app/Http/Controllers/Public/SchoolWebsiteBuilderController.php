<?php

declare(strict_types=1);

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\GalleryAlbum;
use App\Models\AdmissionFormField;
use App\Models\Notice;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\SchoolWebsite\Config;
use App\Models\SchoolWebsite\Page;
use App\Models\SchoolWebsite\Slide;
use App\Models\Staff;
use App\Models\Student;
use Illuminate\Support\Facades\Cache;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

/**
 * Public renderer for the new per-school section-builder website (website_mode
 * = 'builder'). Sits beside the legacy Public\SchoolWebsiteController and reuses
 * the exact same school-context resolution (see [[school-domain-context-flag]]).
 */
class SchoolWebsiteBuilderController extends Controller
{
    /**
     * The school whose public website may render for this request.
     * Only honoured on a genuine school-website context (custom domain or
     * /s/{slug}); app.current_school alone is NOT sufficient.
     */
    private function websiteSchool(): ?School
    {
        return config('app.is_school_domain') ? config('app.current_school') : null;
    }

    /**
     * Render the home page.
     */
    public function index(): View|Response
    {
        $school = $this->websiteSchool();
        if (!$school) {
            abort(404);
        }

        return $this->renderHome($school);
    }

    /**
     * Render the home page using a school slug (preview / our landing).
     */
    public function showBySlug(string $slug): View|Response
    {
        $school = $this->resolveSchoolBySlug($slug);
        $this->enterSlugPreview($school);

        return $this->renderHome($school);
    }

    /**
     * Slug-preview context: school + the base path all internal links must
     * keep (sw_url), so nav/CTA links stay inside /sw2/{slug} instead of
     * escaping to the domain root and 404ing.
     */
    private function enterSlugPreview(School $school): void
    {
        config(['app.current_school' => $school, 'app.is_school_domain' => true]);
        app()->instance('school-website.base', '/sw2/'.$school->slug);
    }

    /**
     * Slug-preview wrappers (set the school context, then delegate).
     */
    public function disclosureBySlug(string $slug, \App\Services\SchoolWebsite\DisclosureService $service): View|Response
    {
        $this->enterSlugPreview($this->resolveSchoolBySlug($slug));
        return $this->disclosure($service);
    }

    public function admissionBySlug(string $slug): View|Response
    {
        $this->enterSlugPreview($this->resolveSchoolBySlug($slug));
        return $this->admission();
    }

    public function pageBySlug(string $slug, string $pageSlug): View|Response
    {
        $this->enterSlugPreview($this->resolveSchoolBySlug($slug));
        return $this->page($pageSlug);
    }

    public function noticesBySlug(string $slug): View|Response
    {
        $this->enterSlugPreview($this->resolveSchoolBySlug($slug));
        return $this->notices();
    }

    public function noticeBySlug(string $slug, int $notice): View|Response
    {
        $this->enterSlugPreview($this->resolveSchoolBySlug($slug));
        return $this->notice($notice);
    }

    public function eventsBySlug(string $slug): View|Response
    {
        $this->enterSlugPreview($this->resolveSchoolBySlug($slug));
        return $this->events();
    }

    public function galleryBySlug(string $slug): View|Response
    {
        $this->enterSlugPreview($this->resolveSchoolBySlug($slug));
        return $this->gallery();
    }

    public function galleryAlbumBySlug(string $slug, int $album): View|Response
    {
        $this->enterSlugPreview($this->resolveSchoolBySlug($slug));
        return $this->galleryAlbum($album);
    }

    /**
     * All-notices listing page (builder-styled).
     */
    public function notices(): View|Response
    {
        [$school, $config] = $this->requireSite();

        $notices = Notice::withoutGlobalScopes()
            ->where('school_id', $school->id)
            ->orderByDesc('published_at')
            ->paginate(12);

        return $this->listingView('notices', $school, $config, [
            'notices'  => $notices,
            'seoTitle' => 'Notices — '.$school->name,
        ]);
    }

    /**
     * Single notice — the full text. The listing only renders a 180-char
     * excerpt, so without this page a long notice can never be read.
     * Visibility deliberately mirrors notices() (no published_at / recipient
     * filter) so every row on the listing opens instead of 404ing.
     */
    public function notice(int $noticeId): View|Response
    {
        [$school, $config] = $this->requireSite();

        $notice = Notice::withoutGlobalScopes()
            ->where('school_id', $school->id)
            ->findOrFail($noticeId);

        return $this->listingView('notice', $school, $config, [
            'notice'   => $notice,
            'seoTitle' => $notice->title.' — '.$school->name,
        ]);
    }

    /**
     * All-events listing page (builder-styled).
     */
    public function events(): View|Response
    {
        [$school, $config] = $this->requireSite();

        $events = Event::withoutGlobalScopes()
            ->where('school_id', $school->id)
            ->orderByDesc('start_date')
            ->paginate(12);

        return $this->listingView('events', $school, $config, [
            'events'   => $events,
            'seoTitle' => 'Events — '.$school->name,
        ]);
    }

    /**
     * Album-grid gallery page (builder-styled).
     */
    public function gallery(): View|Response
    {
        [$school, $config] = $this->requireSite();

        $albums = GalleryAlbum::withoutGlobalScopes()
            ->where('school_id', $school->id)
            ->where('is_published', true)
            ->withCount('images')
            ->with(['images' => fn ($q) => $q->orderBy('sort_order')->limit(1)])
            ->orderByDesc('created_at')
            ->paginate(12);

        return $this->listingView('gallery', $school, $config, [
            'albums'   => $albums,
            'seoTitle' => 'Gallery — '.$school->name,
        ]);
    }

    /**
     * Single album photo grid (builder-styled).
     */
    public function galleryAlbum(int $albumId): View|Response
    {
        [$school, $config] = $this->requireSite();

        $album = GalleryAlbum::withoutGlobalScopes()
            ->where('school_id', $school->id)
            ->where('is_published', true)
            ->with(['images' => fn ($q) => $q->orderBy('sort_order')])
            ->findOrFail($albumId);

        return $this->listingView('gallery-album', $school, $config, [
            'album'    => $album,
            'seoTitle' => $album->title.' — '.$school->name,
        ]);
    }

    /**
     * Guard: resolved school + enabled builder config, or 404.
     *
     * @return array{0: School, 1: Config}
     */
    private function requireSite(): array
    {
        $school = $this->websiteSchool();
        if (!$school) {
            abort(404);
        }
        $config = $this->enabledConfig($school);
        if (!$config) {
            abort(404);
        }

        return [$school, $config];
    }

    /**
     * Shared payload for the builder-styled listing pages.
     *
     * @param array<string, mixed> $extra
     */
    private function listingView(string $view, School $school, Config $config, array $extra): View
    {
        return view('school-website.v2.pages.'.$view, array_merge([
            'school' => $school,
            'config' => $config,
            'colors' => $config->resolved_colors,
            'nav'    => $this->navItems($school),
            'erp'    => $this->erpData($school),
        ], $extra));
    }

    /**
     * Render any page by slug.
     */
    public function page(string $slug): View|Response
    {
        $school = $this->websiteSchool();
        if (!$school) {
            abort(404);
        }

        $config = $this->enabledConfig($school);
        if (!$config) {
            abort(404);
        }

        $page = Page::withoutGlobalScopes()
            ->where('school_id', $school->id)
            ->where('slug', $slug)
            ->where('is_published', true)
            ->first();

        if (!$page) {
            abort(404);
        }

        return $this->renderPage($school, $config, $page);
    }

    /**
     * Resolve + render the home page for a school.
     */
    private function renderHome(School $school): View|Response
    {
        $config = $this->enabledConfig($school);
        if (!$config) {
            abort(404);
        }

        $page = Page::withoutGlobalScopes()
            ->where('school_id', $school->id)
            ->where('type', 'home')
            ->where('is_published', true)
            ->first();

        if (!$page) {
            abort(404);
        }

        return $this->renderPage($school, $config, $page);
    }

    /**
     * CBSE Mandatory Public Disclosure page.
     */
    public function disclosure(\App\Services\SchoolWebsite\DisclosureService $service): View|Response
    {
        $school = $this->websiteSchool();
        if (!$school) {
            abort(404);
        }
        $config = $this->enabledConfig($school);
        if (!$config) {
            abort(404);
        }

        $saved = $service->saved($school);
        $prefill = $service->prefill($school);

        return view('school-website.v2.pages.disclosure', [
            'school' => $school, 'config' => $config, 'colors' => $config->resolved_colors,
            'nav' => $this->navItems($school), 'erp' => $this->erpData($school),
            'sections' => $service->publicSections($school),
            'meta' => [
                'affiliation_no' => $saved['affiliation_no']->value ?? $prefill['affiliation_no'] ?? null,
                'school_code'    => $saved['school_code']->value ?? $prefill['school_code'] ?? null,
                'updated'        => \App\Models\SchoolWebsite\Disclosure::withoutGlobalScopes()
                    ->where('school_id', $school->id)->max('updated_at'),
            ],
            'seoTitle' => 'Mandatory Disclosure — ' . $school->name,
        ]);
    }

    /**
     * Admission enquiry page.
     */
    public function admission(): View|Response
    {
        $school = $this->websiteSchool();
        if (!$school) {
            abort(404);
        }
        $config = $this->enabledConfig($school);
        if (!$config) {
            abort(404);
        }

        $classes = SchoolClass::withoutGlobalScopes()
            ->where('school_id', $school->id)
            ->orderedByLevel()
            ->get();

        $customFields = AdmissionFormField::where('school_id', $school->id)
            ->orderBy('sort_order')
            ->get();

        return view('school-website.v2.pages.admission', [
            'school' => $school, 'config' => $config, 'colors' => $config->resolved_colors,
            'nav' => $this->navItems($school), 'erp' => $this->erpData($school),
            'classes' => $classes, 'customFields' => $customFields,
            'seoTitle' => 'Admissions — ' . $school->name,
        ]);
    }

    /**
     * Assemble a page from its ordered, visible sections.
     */
    private function renderPage(School $school, Config $config, Page $page): View
    {
        $sections = $page->sections()
            ->where('is_visible', true)
            ->with('template')
            ->get()
            ->filter(fn ($section) => $section->template !== null);

        return view('school-website.v2.pages.generic', [
            'school'   => $school,
            'config'   => $config,
            'colors'   => $config->resolved_colors,
            'page'     => $page,
            'sections' => $sections,
            'nav'      => $this->navItems($school),
            'slides'   => $this->slides($school),
            'erp'      => $this->erpData($school),
        ]);
    }

    /**
     * The enabled builder-mode config for a school, or null.
     */
    private function enabledConfig(School $school): ?Config
    {
        return Config::withoutGlobalScopes()
            ->where('school_id', $school->id)
            ->where('is_enabled', true)
            ->where('website_mode', 'builder')
            ->first();
    }

    /**
     * Top-level navigation items (with children) for the header.
     *
     * @return \Illuminate\Support\Collection<int, \App\Models\SchoolWebsite\NavItem>
     */
    private function navItems(School $school)
    {
        return \App\Models\SchoolWebsite\NavItem::withoutGlobalScopes()
            ->where('school_id', $school->id)
            ->whereNull('parent_id')
            ->where('is_visible', true)
            ->with(['children' => fn ($q) => $q->where('is_visible', true)])
            ->orderBy('sort_order')
            ->get();
    }

    /**
     * Active hero slides.
     *
     * @return \Illuminate\Support\Collection<int, Slide>
     */
    private function slides(School $school)
    {
        return Slide::withoutGlobalScopes()
            ->where('school_id', $school->id)
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->get();
    }

    /**
     * Shared ERP data bag consumed by dynamic section partials.
     * Stats are cached to avoid the legacy 3-COUNT-per-hit N+1.
     *
     * @return array<string, mixed>
     */
    private function erpData(School $school): array
    {
        $notices = Notice::withoutGlobalScopes()
            ->where('school_id', $school->id)
            ->orderByDesc('published_at')
            ->limit(6)
            ->get();

        $events = Event::withoutGlobalScopes()
            ->where('school_id', $school->id)
            ->where('start_date', '>=', now()->subDays(7))
            ->orderBy('start_date')
            ->limit(6)
            ->get();

        $albums = GalleryAlbum::withoutGlobalScopes()
            ->where('school_id', $school->id)
            ->where('is_published', true)
            ->with(['images' => fn ($q) => $q->orderBy('sort_order')->limit(6)])
            ->orderByDesc('created_at')
            ->limit(8)
            ->get();

        // Exams with published PUBLIC results — the live-ERP edge no static
        // website vendor can offer (feeds the 'results' section type).
        $resultExams = Cache::remember(
            "school_website:result_exams:{$school->id}",
            now()->addMinutes(5),
            fn () => app(\App\Services\PublicResultService::class)->publicExams($school)
        );

        // Pass-% / toppers showcase for the most recent public exam (analytics
        // are heavier, so cached longer; toppers only when the exam opts in).
        $resultShowcase = Cache::remember(
            "school_website:result_showcase:{$school->id}",
            now()->addMinutes(15),
            function () use ($school, $resultExams) {
                $latest = $resultExams->first();

                return $latest
                    ? app(\App\Services\PublicResultService::class)->summary($school, (int) $latest->id)
                    : null;
            }
        );

        $stats = Cache::remember(
            "school_website:stats:{$school->id}",
            now()->addMinutes(15),
            fn () => [
                'students' => Student::withoutGlobalScopes()->where('school_id', $school->id)->count(),
                'staff'    => Staff::withoutGlobalScopes()->where('school_id', $school->id)->count(),
                'classes'  => SchoolClass::withoutGlobalScopes()->where('school_id', $school->id)->count(),
            ]
        );

        $facilities = \App\Models\SchoolWebsite\Facility::withoutGlobalScopes()
            ->where('school_id', $school->id)
            ->where('is_published', true)
            ->orderBy('sort_order')
            ->get();

        $testimonials = \App\Models\SchoolWebsite\Testimonial::withoutGlobalScopes()
            ->where('school_id', $school->id)
            ->where('is_published', true)
            ->orderBy('sort_order')
            ->get();

        return compact('notices', 'events', 'albums', 'stats', 'facilities', 'testimonials', 'resultExams', 'resultShowcase');
    }

    /**
     * Resolve a school by slug, enforcing domain_status = 'active'.
     */
    private function resolveSchoolBySlug(string $slug): School
    {
        $school = School::where('slug', $slug)
            ->where('domain_status', 'active')
            ->first();

        if (!$school) {
            abort(404, 'This school website is not available.');
        }

        return $school;
    }
}
