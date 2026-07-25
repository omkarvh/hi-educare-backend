<?php

declare(strict_types=1);

namespace App\Http\Controllers\School\Website;

use App\Http\Controllers\Controller;
use App\Models\SchoolWebsite\Page;
use App\Models\SchoolWebsite\Section;
use App\Models\SchoolWebsite\SectionTemplate;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class WebsiteSectionController extends Controller
{
    /** Content keys a section may carry (stored in the content JSON). */
    private const CONTENT_KEYS = ['eyebrow', 'title', 'subtitle', 'body', 'badge', 'cta_text', 'cta_link'];

    /**
     * Add a section (chosen type + visual variant) to a page.
     */
    public function store(Request $request, Page $page): RedirectResponse
    {
        $data = $request->validate([
            'section_template_id' => 'required|integer|exists:school_website_section_templates,id',
        ]);

        $template = SectionTemplate::findOrFail($data['section_template_id']);

        $section = new Section();
        $section->school_id = Auth::user()->school_id;
        $section->school_website_page_id = $page->id;
        $section->section_template_id = $template->id;
        $section->section_type = $template->section_type;
        $section->sort_order = (int) $page->sections()->max('sort_order') + 1;
        $section->is_visible = true;
        $section->content = [];
        $section->save();

        return redirect()
            ->route('school.website.sections.edit', $section->id)
            ->with('success', ucfirst(str_replace('_', ' ', $template->section_type)) . ' section added. Fill in its content.');
    }

    /**
     * Edit a section's content + swap its visual variant.
     */
    public function edit(Section $section): View
    {
        $section->load('template', 'page');

        $variants = SectionTemplate::active()
            ->forType($section->section_type)
            ->orderBy('sort_order')
            ->get();

        return view('school.website.sections.edit', compact('section', 'variants'));
    }

    public function update(Request $request, Section $section): RedirectResponse
    {
        $data = $request->validate([
            'section_template_id' => 'nullable|integer|exists:school_website_section_templates,id',
            'is_visible'          => 'nullable|boolean',
            'content'             => 'nullable|array',
            'image'               => 'nullable|image|mimes:png,jpg,jpeg,webp|max:4096',
        ]);

        $content = $section->content ?? [];
        foreach (self::CONTENT_KEYS as $key) {
            $content[$key] = $request->input("content.$key");
        }

        if ($request->hasFile('image')) {
            if (!empty($content['image'])) {
                Storage::disk('public')->delete($content['image']);
            }
            $content['image'] = $request->file('image')->store('school-website/sections', 'public');
        }

        $section->content = $content;
        $section->is_visible = (bool) ($data['is_visible'] ?? false);

        if (!empty($data['section_template_id'])) {
            $variant = SectionTemplate::find($data['section_template_id']);
            // Only allow swapping within the same section type.
            if ($variant && $variant->section_type === $section->section_type) {
                $section->section_template_id = $variant->id;
            }
        }

        $section->save();

        return redirect()->back()->with('success', 'Section saved.');
    }

    public function destroy(Section $section): RedirectResponse
    {
        $pageId = $section->school_website_page_id;
        $section->delete();

        return redirect()
            ->route('school.website.pages.edit', $pageId)
            ->with('success', 'Section removed.');
    }

    /**
     * Persist a new section order (drag-and-drop). Expects ordered id array.
     */
    public function reorder(Request $request): JsonResponse
    {
        $data = $request->validate([
            'order'   => 'required|array',
            'order.*' => 'integer',
        ]);

        foreach ($data['order'] as $position => $id) {
            // Auto-scoped update — a school can only reorder its own sections.
            Section::where('id', $id)->update(['sort_order' => $position]);
        }

        return response()->json(['status' => 'success']);
    }
}
