<?php

declare(strict_types=1);

namespace App\Http\Controllers\School\Website;

use App\Http\Controllers\Controller;
use App\Models\SchoolWebsite\NavItem;
use App\Models\SchoolWebsite\Page;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

/**
 * Navigation menu manager — the public header/footer render from nav items,
 * so this is where schools reorder, rename, hide or add links.
 */
class WebsiteNavController extends Controller
{
    public function index(): View
    {
        $items = NavItem::whereNull('parent_id')->orderBy('sort_order')->get();
        $pages = Page::where('is_published', true)->orderBy('sort_order')->get();

        return view('school.website.nav.index', compact('items', 'pages'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'label'   => 'required|string|max:80',
            'type'    => 'required|in:page,url',
            'page_id' => 'required_if:type,page|nullable|integer',
            'target'  => 'required_if:type,url|nullable|string|max:255',
        ]);

        if ($data['type'] === 'page') {
            $page = Page::findOrFail((int) $data['page_id']);
            $target = $page->type === 'home' ? '/' : '/'.$page->slug;
        } else {
            $target = trim($data['target']);
        }

        NavItem::create([
            'school_id'  => Auth::user()->school_id,
            'label'      => trim($data['label']),
            'type'       => $data['type'],
            'target'     => $target,
            'sort_order' => (int) NavItem::max('sort_order') + 1,
            'is_visible' => true,
        ]);

        return redirect()->back()->with('success', 'Menu item added.');
    }

    public function update(Request $request, NavItem $navItem): RedirectResponse
    {
        $data = $request->validate([
            'label'      => 'required|string|max:80',
            'target'     => 'nullable|string|max:255',
            'is_visible' => 'nullable|boolean',
        ]);

        $navItem->label = trim($data['label']);
        if ($navItem->type === 'url' && filled($data['target'] ?? null)) {
            $navItem->target = trim($data['target']);
        }
        $navItem->is_visible = (bool) ($data['is_visible'] ?? false);
        $navItem->save();

        return redirect()->back()->with('success', 'Menu item saved.');
    }

    public function destroy(NavItem $navItem): RedirectResponse
    {
        $navItem->delete();

        return redirect()->back()->with('success', 'Menu item removed.');
    }

    public function reorder(Request $request): JsonResponse
    {
        $data = $request->validate([
            'order'   => 'required|array',
            'order.*' => 'integer',
        ]);

        foreach ($data['order'] as $position => $id) {
            // Auto-scoped update — a school can only reorder its own items.
            NavItem::where('id', $id)->update(['sort_order' => $position]);
        }

        return response()->json(['status' => 'success']);
    }
}
