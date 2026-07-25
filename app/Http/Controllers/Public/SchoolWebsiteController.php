<?php

declare(strict_types=1);

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\GalleryAlbum;
use App\Models\Notice;
use App\Models\School;
use App\Models\SchoolFullTemplate;
use App\Models\SchoolLandingConfig;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;
use Illuminate\View\View;
use Illuminate\Http\RedirectResponse;

class SchoolWebsiteController extends Controller
{
    use \App\Http\Controllers\Concerns\CapturesLeads;

    /**
     * The school whose public website may render for this request.
     * Only honoured in a genuine school-website context: a custom-domain hit
     * (IdentifySchoolByDomain sets app.is_school_domain) or a /s/{slug} route
     * (the slug wrappers set the same flags). app.current_school alone is NOT
     * sufficient — ApplySchoolSmtp also sets it for any logged-in school user,
     * including on the central SaaS domain, which must never serve school pages.
     */
    private function websiteSchool(): ?School
    {
        return config('app.is_school_domain') ? config('app.current_school') : null;
    }

    /**
     * Render the school's public landing page.
     */
    public function index(bool $bypassEnabled = false): View|RedirectResponse|Response
    {
        $school = $this->websiteSchool();

        if (!$school) {
            abort(404);
        }

        $query = SchoolLandingConfig::withoutGlobalScopes()
            ->where('school_id', $school->id)
            ->with('template');

        if (!$bypassEnabled) {
            $query->where('is_enabled', true);
        }

        $config = $query->first();

        if (!$config) {
            return redirect()->route('login');
        }

        // Full HTML Template mode — serve raw HTML with school variable injection
        if ($config->isTemplateMode()) {
            $activeTemplate = SchoolFullTemplate::withoutGlobalScopes()
                ->where('school_id', $school->id)
                ->where('is_active', true)
                ->first();

            if ($activeTemplate) {
                $html = $this->injectSchoolVariables($activeTemplate->html_content, $school, $config);
                return response($html, 200, ['Content-Type' => 'text/html']);
            }
            // Fallback to theme mode if no active template found
        }

        // Theme-based mode — require a template assignment
        if (!$config->template) {
            return redirect()->route('login');
        }

        $templateSlug = $config->template->slug;
        $colors = $config->resolved_colors;
        $sections = $config->resolved_sections;

        // Fetch school data — bypass global scope since this is public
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
            ->with(['images' => fn($q) => $q->orderBy('sort_order')->limit(6)])
            ->orderByDesc('created_at')
            ->limit(8)
            ->get();

        // Stats for templates that use them
        $stats = [
            'students' => \App\Models\Student::withoutGlobalScopes()->where('school_id', $school->id)->count(),
            'staff'    => \App\Models\Staff::withoutGlobalScopes()->where('school_id', $school->id)->count(),
            'classes'  => \App\Models\SchoolClass::withoutGlobalScopes()->where('school_id', $school->id)->count(),
        ];

        $viewName = "school-website.templates.{$templateSlug}.index";

        if (!view()->exists($viewName)) {
            $viewName = 'school-website.templates.classic_school.index';
        }

        return view($viewName, compact(
            'school', 'config', 'colors', 'sections',
            'notices', 'events', 'albums', 'stats'
        ));
    }

    /**
     * Public notices listing page.
     */
    public function notices(bool $bypassEnabled = false): View|RedirectResponse
    {
        $school = $this->websiteSchool();
        if (!$school) abort(404);

        $config = $this->getEnabledConfig($school, $bypassEnabled);
        if (!$config) return redirect()->route('login');

        $colors = $config->resolved_colors;

        $notices = Notice::withoutGlobalScopes()
            ->where('school_id', $school->id)
            ->orderByDesc('published_at')
            ->paginate(12);

        $templateSlug = $config->template->slug ?? 'classic_school';
        $viewName = "school-website.templates.{$templateSlug}.pages.notices";

        if (!view()->exists($viewName)) {
            $viewName = 'school-website.pages.notices';
        }

        return view($viewName, compact('school', 'config', 'colors', 'notices'));
    }

    /**
     * Public events listing page.
     */
    public function events(bool $bypassEnabled = false): View|RedirectResponse
    {
        $school = $this->websiteSchool();
        if (!$school) abort(404);

        $config = $this->getEnabledConfig($school, $bypassEnabled);
        if (!$config) return redirect()->route('login');

        $colors = $config->resolved_colors;

        $events = Event::withoutGlobalScopes()
            ->where('school_id', $school->id)
            ->orderByDesc('start_date')
            ->paginate(12);

        $templateSlug = $config->template->slug ?? 'classic_school';
        $viewName = "school-website.templates.{$templateSlug}.pages.events";

        if (!view()->exists($viewName)) {
            $viewName = 'school-website.pages.events';
        }

        return view($viewName, compact('school', 'config', 'colors', 'events'));
    }

    /**
     * Public gallery page.
     */
    public function gallery(bool $bypassEnabled = false): View|RedirectResponse
    {
        $school = $this->websiteSchool();
        if (!$school) abort(404);

        $config = $this->getEnabledConfig($school, $bypassEnabled);
        if (!$config) return redirect()->route('login');

        $colors = $config->resolved_colors;

        $albums = GalleryAlbum::withoutGlobalScopes()
            ->where('school_id', $school->id)
            ->where('is_published', true)
            ->with(['images' => fn($q) => $q->orderBy('sort_order')])
            ->orderByDesc('created_at')
            ->paginate(12);

        $templateSlug = $config->template->slug ?? 'classic_school';
        $viewName = "school-website.templates.{$templateSlug}.pages.gallery";

        if (!view()->exists($viewName)) {
            $viewName = 'school-website.pages.gallery';
        }

        return view($viewName, compact('school', 'config', 'colors', 'albums'));
    }

    /**
     * Public single album view.
     */
    public function galleryAlbum(GalleryAlbum $album, bool $bypassEnabled = false): View|RedirectResponse
    {
        $school = $this->websiteSchool();
        if (!$school) abort(404);

        // Ensure album belongs to this school
        $album = GalleryAlbum::withoutGlobalScopes()
            ->where('school_id', $school->id)
            ->where('is_published', true)
            ->where('id', $album->id)
            ->with(['images' => fn($q) => $q->orderBy('sort_order')])
            ->firstOrFail();

        $config = $this->getEnabledConfig($school, $bypassEnabled);
        if (!$config) return redirect()->route('login');

        $colors = $config->resolved_colors;

        $templateSlug = $config->template->slug ?? 'classic_school';
        $viewName = "school-website.templates.{$templateSlug}.pages.album";

        if (!view()->exists($viewName)) {
            $viewName = 'school-website.pages.album';
        }

        return view($viewName, compact('school', 'config', 'colors', 'album'));
    }

    /**
     * Render the school's public landing page using its slug.
     */
    public function showBySlug(string $slug): View|RedirectResponse|Response
    {
        $school = $this->resolveSchoolBySlug($slug);
        config(['app.current_school' => $school, 'app.is_school_domain' => true]);
        return $this->index();
    }

    /**
     * Public notices listing page using school slug.
     */
    public function noticesBySlug(string $slug): View|RedirectResponse
    {
        $school = $this->resolveSchoolBySlug($slug);
        config(['app.current_school' => $school, 'app.is_school_domain' => true]);
        return $this->notices();
    }

    /**
     * Public events listing page using school slug.
     */
    public function eventsBySlug(string $slug): View|RedirectResponse
    {
        $school = $this->resolveSchoolBySlug($slug);
        config(['app.current_school' => $school, 'app.is_school_domain' => true]);
        return $this->events();
    }

    /**
     * Public gallery listing page using school slug.
     */
    public function galleryBySlug(string $slug): View|RedirectResponse
    {
        $school = $this->resolveSchoolBySlug($slug);
        config(['app.current_school' => $school, 'app.is_school_domain' => true]);
        return $this->gallery();
    }

    /**
     * Public album page using school slug.
     */
    public function galleryAlbumBySlug(string $slug, int $albumId): View|RedirectResponse
    {
        $school = $this->resolveSchoolBySlug($slug);
        config(['app.current_school' => $school, 'app.is_school_domain' => true]);
        $album = GalleryAlbum::withoutGlobalScopes()
            ->where('school_id', $school->id)
            ->findOrFail($albumId);
        return $this->galleryAlbum($album);
    }

    /**
     * Handle public admission enquiries via contact form (custom domain).
     */
    public function submitEnquiry(Request $request): JsonResponse
    {
        $school = $this->websiteSchool();
        if (!$school) {
            return response()->json(['status' => 'error', 'message' => 'School context not identified.'], 400);
        }

        return $this->processEnquiry($request, $school);
    }

    /**
     * Handle public admission enquiries via contact form (slug routing).
     */
    public function submitEnquiryBySlug(Request $request, string $slug): JsonResponse
    {
        $school = $this->resolveSchoolBySlug($slug);
        return $this->processEnquiry($request, $school);
    }

    /**
     * Common processing logic for inquiries.
     */
    private function processEnquiry(Request $request, School $school): JsonResponse
    {
        $validated = $request->validate([
            'name'         => 'required|string|max:255',
            'phone'        => 'required|string|max:20',
            'email'        => 'nullable|email|max:255',
            'enquiry_type' => 'required|string|max:255',
            'class_name'   => 'nullable|string|max:255',
            'message'      => 'required|string|max:5000',
        ]);

        $enquiry = new \App\Models\AdmissionEnquiry();
        $enquiry->school_id = $school->id;
        $enquiry->student_name = $validated['name'];
        $enquiry->parent_name = $validated['name']; // Fallback
        $enquiry->phone = $validated['phone'];
        $enquiry->email = $validated['email'] ?? null;
        $enquiry->class_name = $validated['class_name'] ?? 'Not Specified';
        $enquiry->notes = $validated['message'];
        $enquiry->source = 'Website Form (' . $validated['enquiry_type'] . ')';
        $enquiry->enquiry_date = now();
        $enquiry->status = 'Pending';

        // Feed the structured Lead columns (source/class/stage/session) so website
        // enquiries land on the pipeline board like any other lead.
        $this->stampFunnelForPublicLead($enquiry, $school->id, $validated['class_name'] ?? null);
        $enquiry->save();

        // Fire the same acknowledgement the /apply form sends (previously skipped).
        try {
            \Illuminate\Support\Facades\Notification::route('mail', $enquiry->email)
                ->route('sms', $enquiry->phone)
                ->route('whatsapp', $enquiry->phone)
                ->notify(new \App\Notifications\OnlineAdmissionSubmissionNotification($enquiry));
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::error('Website enquiry notification failed: ' . $e->getMessage());
        }

        return response()->json([
            'status'  => 'success',
            'message' => 'Enquiry submitted successfully! Our team will contact you soon.'
        ]);
    }

    /**
     * Resolve a school by slug, enforcing domain_status = 'active'.
     * Returns 404 if school doesn't exist or domain is not active.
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

    /**
     * Get enabled config for a school, or null.
     */
    private function getEnabledConfig(School $school, bool $bypassEnabled = false): ?SchoolLandingConfig
    {
        $query = SchoolLandingConfig::withoutGlobalScopes()
            ->where('school_id', $school->id)
            ->with('template');

        if (!$bypassEnabled) {
            $query->where('is_enabled', true);
        }

        return $query->first();
    }

    /**
     * Replace placeholder tokens in raw HTML with school-specific values.
     */
    private function injectSchoolVariables(string $html, School $school, SchoolLandingConfig $config): string
    {
        $logoUrl = '';
        if ($school->logo) {
            $logoUrl = \App\Support\Media::url($school->logo);
        }

        $replacements = [
            '{{ $schoolName }}'    => e($school->name ?? ''),
            '{{ $schoolLogo }}'    => $logoUrl,
            '{{ $schoolPhone }}'   => e($school->phone ?? ''),
            '{{ $schoolEmail }}'   => e($school->email ?? ''),
            '{{ $schoolAddress }}' => e($school->address ?? ''),
            '{{ $loginUrl }}'      => route('login'),
            '{{ $currentYear }}'   => date('Y'),
        ];

        return str_replace(array_keys($replacements), array_values($replacements), $html);
    }
}
