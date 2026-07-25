<?php

declare(strict_types=1);

namespace App\Http\Controllers\School\Website;

use App\Http\Controllers\Controller;
use App\Models\SchoolWebsite\NavItem;
use App\Models\SchoolWebsite\Page;
use App\Models\SchoolWebsite\SectionTemplate;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\View\View;

class WebsitePageController extends Controller
{
    public function index(): View
    {
        $pages = Page::withCount('sections')->orderBy('sort_order')->get();

        return view('school.website.pages.index', compact('pages'));
    }

    public function create(): View
    {
        return view('school.website.pages.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'title'       => 'required|string|max:255',
            'type'        => 'required|string|max:40',
            'nav_label'   => 'nullable|string|max:255',
            'show_in_nav' => 'nullable|boolean',
        ]);

        $school = Auth::user()->school;

        $page = new Page();
        $page->school_id = $school->id;
        $page->title = $data['title'];
        $page->type = $data['type'];
        $page->slug = $this->uniqueSlug($school->id, $data['type'] === 'home' ? 'home' : $data['title']);
        $page->nav_label = $data['nav_label'] ?? $data['title'];
        $page->show_in_nav = (bool) ($data['show_in_nav'] ?? true);
        $page->sort_order = (int) Page::max('sort_order') + 1;
        $page->is_published = true;
        $page->save();

        $this->syncNavItem($page);

        return redirect()
            ->route('school.website.pages.edit', $page->id)
            ->with('success', 'Page created. Now add some sections.');
    }

    public function edit(Page $page): View
    {
        $sections = $page->sections()->with('template')->get();

        // Grouped catalog for the "add section" picker.
        $catalog = SectionTemplate::active()
            ->orderBy('section_type')
            ->orderBy('sort_order')
            ->get()
            ->groupBy('section_type');

        return view('school.website.pages.edit', compact('page', 'sections', 'catalog'));
    }

    public function update(Request $request, Page $page): RedirectResponse
    {
        $data = $request->validate([
            'title'           => 'required|string|max:255',
            'nav_label'       => 'nullable|string|max:255',
            'show_in_nav'     => 'nullable|boolean',
            'is_published'    => 'nullable|boolean',
            'seo_title'       => 'nullable|string|max:255',
            'seo_description' => 'nullable|string|max:500',
        ]);

        $page->update([
            'title'           => $data['title'],
            'nav_label'       => $data['nav_label'] ?? $data['title'],
            'show_in_nav'     => (bool) ($data['show_in_nav'] ?? false),
            'is_published'    => (bool) ($data['is_published'] ?? false),
            'seo_title'       => $data['seo_title'] ?? null,
            'seo_description' => $data['seo_description'] ?? null,
        ]);

        $this->syncNavItem($page);

        return redirect()->back()->with('success', 'Page settings saved.');
    }

    public function destroy(Page $page): RedirectResponse
    {
        if ($page->type === 'home') {
            return redirect()->back()->with('error', 'The Home page cannot be deleted.');
        }

        NavItem::where('type', 'page')->where('target', '/'.$page->slug)->delete();
        $page->delete();

        return redirect()
            ->route('school.website.pages.index')
            ->with('success', 'Page deleted.');
    }

    /**
     * Keep the navigation in step with the page: the public header renders
     * from nav items, so "Show in navigation" must create/update/remove one.
     */
    private function syncNavItem(Page $page): void
    {
        $target = $page->type === 'home' ? '/' : '/'.$page->slug;
        $existing = NavItem::where('type', 'page')->where('target', $target)->first();

        if ($page->show_in_nav && $page->is_published) {
            if ($existing) {
                $existing->label = $page->nav_label ?: $page->title;
                $existing->save();
            } else {
                NavItem::create([
                    'school_id'  => $page->school_id,
                    'label'      => $page->nav_label ?: $page->title,
                    'type'       => 'page',
                    'target'     => $target,
                    'sort_order' => (int) NavItem::max('sort_order') + 1,
                    'is_visible' => true,
                ]);
            }
        } elseif ($existing) {
            $existing->delete();
        }
    }

    /**
     * Build a school-unique slug.
     */
    private function uniqueSlug(int $schoolId, string $base): string
    {
        $slug = Str::slug($base) ?: 'page';
        $original = $slug;
        $i = 1;

        while (Page::withoutGlobalScopes()->where('school_id', $schoolId)->where('slug', $slug)->exists()) {
            $slug = $original . '-' . $i++;
        }

        return $slug;
    }
}
