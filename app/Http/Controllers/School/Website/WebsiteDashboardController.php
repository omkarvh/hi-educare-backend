<?php

declare(strict_types=1);

namespace App\Http\Controllers\School\Website;

use App\Http\Controllers\Controller;
use App\Models\GalleryAlbum;
use App\Models\Notice;
use App\Models\SchoolWebsite\Config;
use App\Models\SchoolWebsite\Page;
use App\Models\SchoolWebsite\Slide;
use App\Models\SchoolWebsite\Testimonial;
use App\Services\SchoolWebsite\DisclosureService;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

/**
 * Entry dashboard for the section-builder website CMS.
 * All models auto-scope to the authenticated school via BelongsToSchool.
 */
class WebsiteDashboardController extends Controller
{
    public function index(): View
    {
        $school = Auth::user()->school;
        $config = Config::firstOrNew(['school_id' => $school->id]);

        $stats = [
            'pages'   => Page::count(),
            'slides'  => Slide::count(),
            'enabled' => (bool) $config->is_enabled,
            'mode'    => $config->website_mode ?? 'builder',
        ];

        $pages = Page::orderBy('sort_order')->get();

        $checklist = $this->checklist($school);

        return view('school.website.dashboard', compact('school', 'config', 'stats', 'pages', 'checklist'));
    }

    /**
     * "Make it yours" content checklist — the public site hides empty sections
     * and falls back to starter artwork, so this is where the admin learns
     * what real content is still missing.
     *
     * @return array<int, array{done: bool, label: string, hint: string, url: string}>
     */
    private function checklist(\App\Models\School $school): array
    {
        $slidesTotal = Slide::count();
        $slidesWithPhoto = Slide::whereNotNull('image')->where('image', '!=', '')->count();
        $albums = GalleryAlbum::withoutGlobalScopes()->where('school_id', $school->id)->where('is_published', true)->count();
        $notices = Notice::withoutGlobalScopes()->where('school_id', $school->id)->count();
        $testimonials = Testimonial::count();

        $disclosure = app(DisclosureService::class);
        $disclosureFields = collect($disclosure->schema())->sum(fn ($cat) => count($cat['fields']));
        $disclosureSaved = $disclosure->saved($school)
            ->filter(fn ($d) => trim((string) $d->value) !== '')->count();

        return [
            [
                'done'  => $slidesTotal > 0 && $slidesWithPhoto === $slidesTotal,
                'label' => 'Add real photos to your hero slides',
                'hint'  => $slidesWithPhoto < $slidesTotal ? 'Slides without a photo use the built-in artwork.' : 'All slides have photos.',
                'url'   => route('school.website.slides.index'),
            ],
            [
                'done'  => $albums > 0,
                'label' => 'Publish a photo album',
                'hint'  => 'Powers the Gallery section — it stays hidden until an album is published.',
                'url'   => route('school.gallery.index'),
            ],
            [
                'done'  => $notices > 0,
                'label' => 'Publish a notice',
                'hint'  => 'Feeds the news ticker and the Announcements section.',
                'url'   => route('school.notices.index'),
            ],
            [
                'done'  => $testimonials > 0,
                'label' => 'Add parent & alumni testimonials',
                'hint'  => 'Replace the starter quotes with real voices from your community.',
                'url'   => route('school.website.testimonials.index'),
            ],
            [
                'done'  => $disclosureFields > 0 && $disclosureSaved >= $disclosureFields,
                'label' => "CBSE Mandatory Disclosure — {$disclosureSaved} of {$disclosureFields} fields",
                'hint'  => 'Required for CBSE-affiliated schools; shown on your public website.',
                'url'   => route('school.website.disclosure.edit'),
            ],
        ];
    }
}
