<?php
namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\FooterColumn;
use App\Models\LandingPageSection;
use App\Models\MenuItem;
use App\Models\Page;
use Illuminate\Http\Request;

class MenuController extends Controller
{
    public function index()
    {
        $menuItems = MenuItem::orderBy('order')->get();
        // Fetch nav settings specifically
        $keys = [
            'front_nav_style', 'front_nav_bg_color', 'front_nav_text_color', 'front_nav_sticky', 'front_nav_logo_type',
            'front_footer_bg_color', 'front_footer_text_color', 'front_footer_description', 'front_footer_copyright',
            'front_footer_social_facebook', 'front_footer_social_twitter', 'front_footer_social_linkedin', 'front_footer_social_instagram',
            'front_footer_social_youtube', 'front_footer_social_github', 'front_footer_social_whatsapp',
            'front_footer_company_name',
            'front_seo_title', 'front_seo_title_suffix', 'front_seo_description', 'front_seo_keywords',
            'front_primary_color', // used by the "Solid Brand" header preset
            'front_font_pair', 'front_fx_progress', 'front_fx_reveal',
        ];
        $settings = \App\Models\Setting::whereIn('key', $keys)->pluck('value', 'key');

        // Real link targets for the URL picker/datalist + dead-link detection.
        $sectionAnchors = LandingPageSection::orderBy('order')->get(['id', 'title', 'anchor'])
            ->map(fn ($s) => ['url' => '/#' . ($s->anchor ?: 'section-' . $s->id), 'label' => str_replace(['{', '}'], '', $s->title) . ' (section)']);
        $pageLinks = Page::orderBy('title')->get(['title', 'slug'])
            ->map(fn ($p) => ['url' => '/' . $p->slug, 'label' => $p->title . ' (page)']);
        $linkSuggestions = collect([
            ['url' => '/', 'label' => 'Home'],
            ['url' => '/blog', 'label' => 'Blog'],
            ['url' => '/register', 'label' => 'Register / Start Trial'],
            ['url' => '/login', 'label' => 'Login'],
        ])->concat($sectionAnchors)->concat($pageLinks);

        $knownUrls = $linkSuggestions->pluck('url')->all();
        $footerColumns = rescue(fn () => FooterColumn::orderBy('order')->get(), collect(), false);

        return view('superadmin.menu.index', compact('menuItems', 'settings', 'linkSuggestions', 'knownUrls', 'footerColumns'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'title' => 'required|string|max:255',
            'url' => ['required', 'string', 'max:255', 'not_regex:/^\/?#\d+$/'],
            'is_button' => 'sometimes|boolean',
            'parent_id' => 'nullable|exists:menu_items,id',
            'target' => 'nullable|in:_blank',
        ], [
            'url.not_regex' => 'Numeric anchors like "#29" no longer work — pick a section from the suggestions (e.g. "/#features").',
        ]);
        $data['is_button'] = $request->has('is_button');
        $data['order'] = MenuItem::max('order') + 1;
        // Only one level of nesting: a child cannot become a parent's parent.
        if (!empty($data['parent_id']) && MenuItem::find($data['parent_id'])?->parent_id) {
            return back()->withErrors(['parent_id' => 'Dropdowns are one level deep — pick a top-level item as the parent.']);
        }
        MenuItem::create($data);
        return back()->with('success', 'Menu item added.');
    }

    public function update(Request $request, MenuItem $item)
    {
        $data = $request->validate([
            'title' => 'required|string|max:255',
            'url' => ['required', 'string', 'max:255', 'not_regex:/^\/?#\d+$/'],
            'is_button' => 'sometimes|boolean',
            'is_visible' => 'required|boolean',
        ], [
            'url.not_regex' => 'Numeric anchors like "#29" no longer work — pick a section from the suggestions (e.g. "/#features").',
        ]);
        $data['is_button'] = $request->has('is_button');
        $item->update($data);
        return back()->with('success', 'Menu item updated.');
    }

    public function destroy(MenuItem $item)
    {
        $item->delete();
        return back()->with('success', 'Menu item deleted.');
    }

    public function reorder(Request $request)
    {
        $request->validate(['order' => 'required|array']);
        foreach ($request->order as $index => $itemId) {
            MenuItem::where('id', $itemId)->update(['order' => $index + 1]);
        }
        return response()->json(['status' => 'success']);
    }

    /** Replace all footer columns from the Footer tab editor. */
    public function updateFooter(Request $request)
    {
        $data = $request->validate([
            'columns' => 'nullable|array',
            'columns.*.title' => 'required|string|max:100',
            'columns.*.links' => 'nullable|array',
            'columns.*.links.*.label' => 'required|string|max:100',
            'columns.*.links.*.url' => 'required|string|max:255',
            'columns.*.links.*.target' => 'nullable|in:_blank',
        ]);

        FooterColumn::query()->delete();
        foreach (array_values($data['columns'] ?? []) as $i => $column) {
            FooterColumn::create([
                'title' => $column['title'],
                'order' => $i + 1,
                'links' => array_values(array_map(
                    fn ($link) => array_filter([
                        'label' => $link['label'],
                        'url' => $link['url'],
                        'target' => $link['target'] ?? null,
                    ]),
                    $column['links'] ?? []
                )),
            ]);
        }

        return back()->with('success', 'Footer columns updated.');
    }

    public function updateSettings(Request $request)
    {
        // Simple key-value storage in existing 'settings' table
        $data = $request->validate([
            'front_nav_style' => 'required|string', // glass, solid, transparent
            'front_nav_bg_color' => 'nullable|string',
            'front_nav_text_color' => 'nullable|string',
            'front_nav_sticky' => 'sometimes|boolean',
            'front_nav_logo_type' => 'nullable|string',
            // Footer Settings
            'front_footer_bg_color' => 'nullable|string',
            'front_footer_text_color' => 'nullable|string',
            'front_footer_description' => 'nullable|string',
            'front_footer_copyright' => 'nullable|string',
            'front_footer_social_facebook' => 'nullable|string',
            'front_footer_social_twitter' => 'nullable|string',
            'front_footer_social_linkedin' => 'nullable|string',
            'front_footer_social_instagram' => 'nullable|string',
            'front_footer_social_youtube' => 'nullable|string',
            'front_footer_social_github' => 'nullable|string',
            'front_footer_social_whatsapp' => 'nullable|string',
            'front_footer_company_name' => 'nullable|string', // Allow overriding app name in footer
            // Theming (Phase 4)
            'front_font_pair' => ['nullable', \Illuminate\Validation\Rule::in(array_keys(\App\Landing\FontPairs::all()))],
            'front_fx_progress' => 'sometimes|boolean',
            'front_fx_reveal' => 'sometimes|boolean',
            // SEO (rendered by the public layout head)
            'front_seo_title' => 'nullable|string|max:120',
            'front_seo_title_suffix' => 'nullable|string|max:120',
            'front_seo_description' => 'nullable|string|max:300',
            'front_seo_keywords' => 'nullable|string|max:300',
        ]);

        foreach ($data as $key => $value) {
            \App\Models\Setting::updateOrCreate(['key' => $key], ['value' => $value]);
        }

        return back()->with('success', 'Navigation settings updated.');
    }
}
