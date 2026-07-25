<?php

declare(strict_types=1);

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\ReadyTemplate;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class TemplateController extends Controller
{
    public function index(Request $request): View
    {
        $search = $request->input('search');
        $category = $request->input('category', 'all');

        $query = ReadyTemplate::query();

        if ($search) {
            $query->where('name', 'like', "%{$search}%");
        }

        if ($category !== 'all') {
            $query->where('category', $category);
        }

        $templates = $query->latest()->paginate(16)->withQueryString();

        $categoryCounts = ReadyTemplate::select('category', \DB::raw('count(*) as total'))
            ->groupBy('category')
            ->pluck('total', 'category');
            
        $totalTemplates = ReadyTemplate::count();

        return view('superadmin.templates.index', compact(
            'templates', 'categoryCounts', 'totalTemplates', 'search', 'category'
        ));
    }

    public function create(): View
    {
        return view('superadmin.templates.create');
    }

    /**
     * Full-screen Canvas Designer (fabric) for platform-wide ready templates.
     * Opened blank for a new design; canvas ready templates re-enter it via edit().
     */
    public function designer(): View
    {
        return view('superadmin.templates.designer', [
            'template' => null,
            'categories' => $this->canvasCategories(),
        ]);
    }

    /**
     * Category options for the designer's selector: the known platform set,
     * plus any categories already present in the catalog.
     */
    private function canvasCategories(?string $ensure = null): array
    {
        $known = ['id_card', 'staff_id_card', 'bonafide', 'transfer_certificate', 'character_certificate', 'marksheet', 'fee_receipt', 'interactive'];
        $existing = ReadyTemplate::query()->distinct()->orderBy('category')->pluck('category')->all();
        $all = array_values(array_unique(array_merge($known, $existing)));
        if ($ensure && !in_array($ensure, $all, true)) {
            $all[] = $ensure;
        }

        return $all;
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'content' => 'required|string',
            'category' => 'required|string',
            'content_json' => 'nullable|string',
            'card_width_mm' => 'nullable|numeric|min:20|max:500|required_with:card_height_mm',
            'card_height_mm' => 'nullable|numeric|min:20|max:500|required_with:card_width_mm',
            'thumbnail' => 'nullable|image|max:2048|mimes:jpg,jpeg,png,webp',
            'thumbnail_data' => 'nullable|string|max:2000000',
        ]);

        if ($request->has('is_base64') && $request->is_base64 == '1') {
            $validated['content'] = base64_decode($validated['content']);
        }

        if ($request->hasFile('thumbnail')) {
            $validated['thumbnail_path'] = $request->file('thumbnail')
                ->storeAs('template-thumbnails', uniqid('rt_', true) . '.' . $request->file('thumbnail')->extension(), 'public');
        } elseif ($path = $this->storeThumbnailData($request->input('thumbnail_data'))) {
            $validated['thumbnail_path'] = $path;
        }

        unset($validated['thumbnail'], $validated['thumbnail_data']);

        ReadyTemplate::create($validated);

        return redirect()->route('superadmin.templates.index')
            ->with('success', 'Template created successfully.');
    }

    public function edit(ReadyTemplate $template): View
    {
        // Canvas designs re-open in the full-screen designer; classic HTML in Summernote.
        if ($template->is_canvas_design) {
            return view('superadmin.templates.designer', [
                'template' => $template,
                'categories' => $this->canvasCategories($template->category),
            ]);
        }

        return view('superadmin.templates.edit', compact('template'));
    }

    public function update(Request $request, ReadyTemplate $template): RedirectResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'content' => 'required|string',
            'category' => 'required|string',
            'content_json' => 'nullable|string',
            'card_width_mm' => 'nullable|numeric|min:20|max:500|required_with:card_height_mm',
            'card_height_mm' => 'nullable|numeric|min:20|max:500|required_with:card_width_mm',
            'thumbnail' => 'nullable|image|max:2048|mimes:jpg,jpeg,png,webp',
            'thumbnail_data' => 'nullable|string|max:2000000',
        ]);

        if ($request->has('is_base64') && $request->is_base64 == '1') {
            $validated['content'] = base64_decode($validated['content']);
        }

        // Handle thumbnail removal
        if ($request->boolean('remove_thumbnail') && $template->thumbnail_path) {
            Storage::disk('public')->delete($template->thumbnail_path);
            $validated['thumbnail_path'] = null;
        }

        // Handle new thumbnail upload (file) or the designer's auto-generated PNG
        if ($request->hasFile('thumbnail')) {
            // Delete old thumbnail if exists
            if ($template->thumbnail_path) {
                Storage::disk('public')->delete($template->thumbnail_path);
            }
            $validated['thumbnail_path'] = $request->file('thumbnail')
                ->storeAs('template-thumbnails', uniqid('rt_', true) . '.' . $request->file('thumbnail')->extension(), 'public');
        } elseif ($path = $this->storeThumbnailData($request->input('thumbnail_data'))) {
            if ($template->thumbnail_path) {
                Storage::disk('public')->delete($template->thumbnail_path);
            }
            $validated['thumbnail_path'] = $path;
        }

        unset($validated['thumbnail'], $validated['thumbnail_data']);

        $template->update($validated);

        return redirect()->route('superadmin.templates.index')
            ->with('success', 'Template updated successfully.');
    }

    /**
     * Persist the card designer's auto-generated thumbnail (base64 PNG data URI).
     * Returns the stored path, or null when absent/invalid.
     */
    private function storeThumbnailData(?string $dataUri): ?string
    {
        if (!$dataUri || !str_starts_with($dataUri, 'data:image/png;base64,')) {
            return null;
        }

        $binary = base64_decode(substr($dataUri, strlen('data:image/png;base64,')), true);
        if ($binary === false || $binary === '') {
            return null;
        }

        $path = 'template-thumbnails/' . uniqid('rt_', true) . '.png';

        return Storage::disk('public')->put($path, $binary) ? $path : null;
    }

    public function destroy(ReadyTemplate $template): RedirectResponse
    {
        // Clean up thumbnail file
        if ($template->thumbnail_path) {
            Storage::disk('public')->delete($template->thumbnail_path);
        }

        $template->delete();

        return redirect()->route('superadmin.templates.index')
            ->with('success', 'Template deleted successfully.');
    }
}
