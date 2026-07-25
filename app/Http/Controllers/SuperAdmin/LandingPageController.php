<?php

declare(strict_types=1);

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Landing\SectionRegistry;
use App\Models\LandingPageSection;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\View;
use Illuminate\Validation\Rule;
use Illuminate\View\View as BladeView;

class LandingPageController extends Controller
{
    public function index(): BladeView
    {
        $sections = LandingPageSection::orderBy('order')->get();
        // Check if landing page is disabled (redirects to login)
        $isDisabled = \App\Models\Setting::where('key', 'disable_landing_page')->value('value');
        return view('superadmin.landing-page.index', compact('sections', 'isDisabled'));
    }

    public function toggleVisibility(Request $request): RedirectResponse
    {
        $setting = \App\Models\Setting::firstOrNew(['key' => 'disable_landing_page']);
        $setting->value = $setting->value ? 0 : 1; // Toggle 1/0
        $setting->save();

        $message = $setting->value ? 'Landing Page Disabled. Users will be redirected to Login.' : 'Landing Page Enabled.';
        return redirect()->back()->with('success', $message);
    }

    public function create(): BladeView
    {
        // Every available type, grouped for the picker — from the registry.
        return view('superadmin.landing-page.create', ['groups' => SectionRegistry::grouped()]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'section_type' => ['required', 'string', Rule::in(SectionRegistry::keys())],
            'title' => 'required|string|max:255',
        ]);

        $type = SectionRegistry::find($data['section_type']);

        // Get the highest order number and add 1
        $data['order'] = LandingPageSection::max('order') + 1;

        // Seed canned content/copy where the type defines it.
        if ($type::defaultTitle() !== null) {
            $data['title'] = $type::defaultTitle();
        }
        if ($type::defaultSubtitle() !== null) {
            $data['subtitle'] = $type::defaultSubtitle();
        }
        if ($type::defaults() !== []) {
            $data['content'] = $type::defaults();
        }

        $data['anchor'] = $this->uniqueAnchor($data['title']);

        $section = LandingPageSection::create($data);

        // Redirect to the edit page to fill in the details
        return redirect()->route('superadmin.landingpage.edit', $section->id)->with('success', 'Section created! Now add the details.');
    }

    public function edit(LandingPageSection $section): BladeView
    {
        return view('superadmin.landing-page.edit', compact('section'));
    }

    /** Slug for nav anchors ("/#features"), unique across sections. */
    private function uniqueAnchor(string $title, ?int $ignoreId = null): string
    {
        $base = \Illuminate\Support\Str::slug(str_replace(['{', '}'], '', $title)) ?: 'section';
        $anchor = $base;
        $i = 2;
        while (LandingPageSection::where('anchor', $anchor)->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))->exists()) {
            $anchor = $base . '-' . $i++;
        }
        return $anchor;
    }

    public function update(Request $request, LandingPageSection $section): RedirectResponse
    {
        $type = SectionRegistry::find($section->section_type);

        // Whitelisted columns only — the model is $guarded = [], so mass
        // assignment must be constrained here. section_type is immutable.
        $data = $request->validate(array_merge([
            'title' => 'nullable|string|max:255',
            'subtitle' => 'nullable|string|max:2000',
            'anchor' => 'nullable|string|max:100',
            'is_visible' => 'nullable|boolean',
            'background_color' => 'nullable|string|max:30',
            'content' => 'nullable|array',
        ], $type ? $type::rules() : []));

        if ($request->filled('anchor')) {
            $data['anchor'] = $this->uniqueAnchor($request->input('anchor'), $section->id);
        }

        // Handle the main background_image (for hero)
        if ($request->hasFile('background_image')) {
            $path = $request->file('background_image')->store('landing-page', 'public');
            $data['background_image'] = $path;
        }

        // Handle images within the 'content' array
        if ($request->hasFile('content.image')) {
            $path = $request->file('content.image')->store('landing-page', 'public');
            // We need to merge this path back into the content array
            $data['content']['image'] = $path;
        }

        $section->update($data);

        return redirect()->route('superadmin.landingpage.index')->with('success', 'Section updated successfully.');
    }

    public function destroy(LandingPageSection $section): RedirectResponse
    {
        $section->delete();
        return redirect()->route('superadmin.landingpage.index')->with('success', 'Section deleted successfully.');
    }

    public function reorder(Request $request): JsonResponse
    {
        $request->validate(['order' => 'required|array']);

        foreach ($request->order as $index => $sectionId) {
            LandingPageSection::where('id', $sectionId)->update(['order' => $index + 1]);
        }

        // Return a JSON response for the AJAX call
        return response()->json(['status' => 'success', 'message' => 'Order updated successfully.']);
    }

    public function uploadImage(Request $request): JsonResponse
    {
        $request->validate([
            'image' => 'required|image|mimes:jpeg,png,jpg,gif,svg|max:2048',
        ]);

        if ($request->hasFile('image')) {
            $path = $request->file('image')->store('landing-page/uploads', 'public');
            $url = \App\Support\Media::url($path);
            return response()->json(['url' => $url, 'status' => 'success']);
        }

        return response()->json(['status' => 'error', 'message' => 'No image uploaded.'], 400);
    }

    /**
     * Real preview of a section TYPE rendered from its seed content — used by
     * the picker cards so admins see what a block actually looks like.
     */
    public function previewType(string $type): string
    {
        $class = SectionRegistry::find($type);
        abort_unless($class !== null, 404);

        $section = new LandingPageSection();
        $section->section_type = $type;
        $section->title = $class::defaultTitle() ?? null;
        $section->subtitle = $class::defaultSubtitle();
        $section->content = $class::defaults();
        $section->background_image = null;

        // Some sections render live data in preview too (pricing, blog feed).
        $plans = rescue(fn () => \App\Models\Plan::all(), collect(), false);

        $sectionHtml = View::make('landing-page.sections.' . $type, compact('section', 'plans'))->render();

        return View::make('landing-page.preview-shell', compact('sectionHtml'))->render();
    }

    public function preview(Request $request): string
    {
        $sectionType = $request->section_type;
        abort_unless(SectionRegistry::find((string) $sectionType) !== null, 422);

        // Mock a LandingPageSection object
        $section = new LandingPageSection();
        $section->section_type = $sectionType;
        $section->title = $request->title;
        $section->subtitle = $request->subtitle;
        $section->content = $request->content ?? [];
        $section->background_image = null; // Cannot preview file uploads easily without saving

        // Render the section through the preview shell — the same tokens
        // and landing.css the live site uses, so the preview cannot lie.
        $sectionHtml = View::make('landing-page.sections.' . $sectionType, compact('section'))->render();

        return View::make('landing-page.preview-shell', compact('sectionHtml'))->render();
    }
}
