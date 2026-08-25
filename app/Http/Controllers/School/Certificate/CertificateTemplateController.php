<?php

declare(strict_types=1);

namespace App\Http\Controllers\School\Certificate;

use App\Http\Controllers\Controller;
use App\Models\Certificate;
use App\Models\ReadyTemplate;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class CertificateTemplateController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(): View
    {
        // Engagement designs (birthday cards, festival banners) live in the same
        // table but belong to the Engagement module — never list them here.
        $templates = Certificate::excludingEngagement()->with('readyTemplate')->latest()->get();
        return view('school.certificates.templates.index', compact('templates'));
    }

    /**
     * Show the form for creating a new resource.
     * If a template_id is passed, pre-load that template's content into the editor.
     */
    public function create(Request $request): View
    {
        // For the category tabs, get aggregate counts (lightweight query).
        // Engagement gallery designs are excluded — they have their own picker.
        $categoryCounts = ReadyTemplate::select('category', \DB::raw('count(*) as count'))
            ->whereNotIn('category', Certificate::ENGAGEMENT_CATEGORIES)
            ->groupBy('category')
            ->pluck('count', 'category');
            
        $totalTemplates = $categoryCounts->sum();

        // If user selected a prebuilt template or chose 'scratch', open editor mode
        $selectedTemplate = null;
        if ($request->filled('template_id')) {
            if ($request->template_id === 'scratch') {
                $selectedTemplate = 'scratch';
            } else {
                $selectedTemplate = ReadyTemplate::find($request->template_id);
            }
        }

        // The visual card designer is a dedicated full-screen page: entered from
        // scratch (?editor=fabric) or by picking a Canvas Designer gallery
        // template (ReadyTemplate with content_json). Classic HTML gallery
        // templates keep opening in Summernote.
        if ($selectedTemplate === 'scratch' && $request->get('editor') === 'fabric') {
            return view('school.certificates.templates.designer', ['certificateTemplate' => null]);
        }
        if ($selectedTemplate instanceof ReadyTemplate && $selectedTemplate->is_canvas_design) {
            return view('school.certificates.templates.designer', [
                'certificateTemplate' => null,
                'readyTemplate' => $selectedTemplate,
            ]);
        }

        // Filter parameters
        $activeCategory = $request->get('category', 'all');
        $searchQuery = $request->get('search', '');

        // Fetch paginated templates (engagement gallery designs excluded).
        $query = ReadyTemplate::query()
            ->whereNotIn('category', Certificate::ENGAGEMENT_CATEGORIES);

        if ($activeCategory !== 'all') {
            $query->where('category', $activeCategory);
        }

        if (!empty($searchQuery)) {
            $query->where('name', 'like', '%' . $searchQuery . '%');
        }

        $paginatedTemplates = $query->paginate(12)->appends($request->query());

        return view('school.certificates.templates.create', compact(
            'categoryCounts',
            'totalTemplates',
            'activeCategory',
            'searchQuery',
            'paginatedTemplates',
            'selectedTemplate'
        ));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'content' => 'required|string',
            'type' => 'required|in:student,staff_id_card,marksheet,fee_receipt,admit_card',
            'category' => 'nullable|in:' . implode(',', Certificate::CATEGORIES),
            'is_exit_document' => 'nullable|boolean',
            'editor_type' => 'nullable|in:' . implode(',', Certificate::EDITOR_TYPES),
            'content_json' => 'nullable|string|required_if:editor_type,fabric',
            'back_content' => 'nullable|string',
            'back_content_json' => 'nullable|string',
            'card_width_mm' => 'nullable|numeric|min:20|max:500|required_with:card_height_mm',
            'card_height_mm' => 'nullable|numeric|min:20|max:500|required_with:card_width_mm',
            'thumbnail' => 'nullable|image|max:2048|mimes:jpg,jpeg,png,webp',
            'thumbnail_data' => 'nullable|string|max:2000000',
            'ready_template_id' => 'nullable|integer|exists:ready_templates,id',
        ]);

        $validated['editor_type'] = $validated['editor_type'] ?? 'summernote';
        $validated['category'] = $this->resolveCategory($validated, $request->input('ready_template_id'));
        // An unchecked box posts nothing, so read it explicitly or it can only ever
        // be turned on.
        $validated['is_exit_document'] = $request->boolean('is_exit_document');

        // Handle thumbnail upload (file) or the designer's auto-generated PNG
        if ($request->hasFile('thumbnail')) {
            $schoolId = auth()->user()->school_id;
            $validated['thumbnail_path'] = $request->file('thumbnail')
                ->storeAs(
                    'certificate-thumbnails/' . $schoolId,
                    uniqid('cert_', true) . '.' . $request->file('thumbnail')->extension(),
                    'public'
                );
        } elseif ($path = $this->storeThumbnailData($request->input('thumbnail_data'))) {
            $validated['thumbnail_path'] = $path;
        }

        unset($validated['thumbnail'], $validated['thumbnail_data']);

        Certificate::create($validated);
        return redirect()->route('school.certificate-templates.index')->with('success', 'Template created successfully.');
    }

    /**
     * Display the specified resource.
     */
    public function show(Certificate $certificateTemplate): RedirectResponse
    {
        // For now, redirect to edit view since there is no standalone show view
        return redirect()->route('school.certificate-templates.edit', $certificateTemplate->id);
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Certificate $certificateTemplate): View
    {
        if ($certificateTemplate->editor_type === 'fabric') {
            return view('school.certificates.templates.designer', compact('certificateTemplate'));
        }

        $certificateTemplate->load('readyTemplate');
        return view('school.certificates.templates.edit', compact('certificateTemplate'));
    }


    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Certificate $certificateTemplate): RedirectResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'content' => 'required|string',
            'type' => 'required|in:student,staff_id_card,marksheet,fee_receipt,admit_card',
            'category' => 'nullable|in:' . implode(',', Certificate::CATEGORIES),
            'is_exit_document' => 'nullable|boolean',
            'editor_type' => 'nullable|in:' . implode(',', Certificate::EDITOR_TYPES),
            'content_json' => 'nullable|string|required_if:editor_type,fabric',
            'back_content' => 'nullable|string',
            'back_content_json' => 'nullable|string',
            'card_width_mm' => 'nullable|numeric|min:20|max:500|required_with:card_height_mm',
            'card_height_mm' => 'nullable|numeric|min:20|max:500|required_with:card_width_mm',
            'thumbnail' => 'nullable|image|max:2048|mimes:jpg,jpeg,png,webp',
            'thumbnail_data' => 'nullable|string|max:2000000',
        ]);

        // Never let a form post silently switch a template's editor mode
        unset($validated['editor_type']);

        $validated['category'] = $this->resolveCategory($validated, $certificateTemplate->ready_template_id);
        $validated['is_exit_document'] = $request->boolean('is_exit_document');

        // Handle thumbnail removal
        if ($request->boolean('remove_thumbnail') && $certificateTemplate->thumbnail_path) {
            Storage::disk('public')->delete($certificateTemplate->thumbnail_path);
            $validated['thumbnail_path'] = null;
        }

        // Handle new thumbnail upload (file) or the designer's auto-generated PNG
        if ($request->hasFile('thumbnail')) {
            // Delete old thumbnail if exists
            if ($certificateTemplate->thumbnail_path) {
                Storage::disk('public')->delete($certificateTemplate->thumbnail_path);
            }
            $schoolId = auth()->user()->school_id;
            $validated['thumbnail_path'] = $request->file('thumbnail')
                ->storeAs(
                    'certificate-thumbnails/' . $schoolId,
                    uniqid('cert_', true) . '.' . $request->file('thumbnail')->extension(),
                    'public'
                );
        } elseif ($path = $this->storeThumbnailData($request->input('thumbnail_data'))) {
            if ($certificateTemplate->thumbnail_path) {
                Storage::disk('public')->delete($certificateTemplate->thumbnail_path);
            }
            $validated['thumbnail_path'] = $path;
        }

        unset($validated['thumbnail'], $validated['thumbnail_data']);

        $certificateTemplate->update($validated);
        return redirect()->route('school.certificate-templates.index')->with('success', 'Template updated successfully.');
    }

    /**
     * The posted category wins when the user picked one ("Used for" on the form);
     * otherwise classify from the design itself. A staff template is always a
     * staff card whatever the form said.
     */
    private function resolveCategory(array $validated, $readyTemplateId): string
    {
        if (($validated['type'] ?? null) === 'staff_id_card') {
            return 'staff_id_card';
        }

        if (!empty($validated['category'])) {
            return $validated['category'];
        }

        $readyCategory = $readyTemplateId
            ? ReadyTemplate::whereKey($readyTemplateId)->value('category')
            : null;

        return Certificate::deriveCategory(
            $validated['type'] ?? null,
            $validated['name'] ?? null,
            $validated['card_width_mm'] ?? null,
            $validated['card_height_mm'] ?? null,
            is_string($readyCategory) ? $readyCategory : null
        );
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

        $path = 'certificate-thumbnails/' . auth()->user()->school_id . '/' . uniqid('cert_', true) . '.png';

        return Storage::disk('public')->put($path, $binary) ? $path : null;
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Certificate $certificateTemplate): RedirectResponse
    {
        // Clean up thumbnail file
        if ($certificateTemplate->thumbnail_path) {
            Storage::disk('public')->delete($certificateTemplate->thumbnail_path);
        }

        $certificateTemplate->delete();
        return redirect()->route('school.certificate-templates.index')->with('success', 'Template deleted successfully.');
    }
}
