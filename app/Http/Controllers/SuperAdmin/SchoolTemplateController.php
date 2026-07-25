<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\LandingPageTemplate;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class SchoolTemplateController extends Controller
{
    /**
     * Display all landing page templates.
     */
    public function index()
    {
        $templates = LandingPageTemplate::withCount(['schoolConfigs as active_schools_count' => function ($q) {
            $q->where('is_enabled', true);
        }])->orderBy('name')->get();

        return view('superadmin.school-templates.index', compact('templates'));
    }

    /**
     * Show the create form.
     */
    public function create()
    {
        return view('superadmin.school-templates.create');
    }

    /**
     * Store a new template.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name'             => 'required|string|max:255',
            'slug'             => ['required', 'string', 'max:100', 'unique:landing_page_templates,slug', 'regex:/^[a-z0-9_]+$/'],
            'description'      => 'nullable|string|max:1000',
            'thumbnail'        => 'nullable|image|mimes:png,jpg,jpeg,webp|max:2048',
            'color_presets'    => 'nullable|json',
            'default_sections' => 'nullable|json',
            'is_active'        => 'nullable',
        ]);

        $validated['is_active'] = $request->has('is_active');
        $validated['color_presets'] = json_decode($validated['color_presets'] ?? '[]', true);
        $validated['default_sections'] = json_decode($validated['default_sections'] ?? '["hero","about","notices","events","gallery","contact"]', true);

        if ($request->hasFile('thumbnail')) {
            $validated['thumbnail'] = $request->file('thumbnail')->store('school-templates', 'public');
        }

        LandingPageTemplate::create($validated);

        return redirect()->route('superadmin.school-templates.index')
            ->with('success', 'Template created successfully.');
    }

    /**
     * Show the edit form.
     */
    public function edit(LandingPageTemplate $school_template)
    {
        return view('superadmin.school-templates.edit', ['template' => $school_template]);
    }

    /**
     * Update the template.
     */
    public function update(Request $request, LandingPageTemplate $school_template)
    {
        $validated = $request->validate([
            'name'             => 'required|string|max:255',
            'slug'             => ['required', 'string', 'max:100', Rule::unique('landing_page_templates', 'slug')->ignore($school_template->id), 'regex:/^[a-z0-9_]+$/'],
            'description'      => 'nullable|string|max:1000',
            'thumbnail'        => 'nullable|image|mimes:png,jpg,jpeg,webp|max:2048',
            'color_presets'    => 'nullable|json',
            'default_sections' => 'nullable|json',
            'is_active'        => 'nullable',
        ]);

        $validated['is_active'] = $request->has('is_active');
        $validated['color_presets'] = json_decode($validated['color_presets'] ?? '[]', true);
        $validated['default_sections'] = json_decode($validated['default_sections'] ?? '[]', true);

        if ($request->hasFile('thumbnail')) {
            if ($school_template->thumbnail) {
                Storage::disk('public')->delete($school_template->thumbnail);
            }
            $validated['thumbnail'] = $request->file('thumbnail')->store('school-templates', 'public');
        }

        $school_template->update($validated);

        return redirect()->route('superadmin.school-templates.index')
            ->with('success', 'Template updated successfully.');
    }

    /**
     * Delete a template (only if no schools actively use it).
     */
    public function destroy(LandingPageTemplate $school_template)
    {
        $activeCount = $school_template->schoolConfigs()->where('is_enabled', true)->count();

        if ($activeCount > 0) {
            return redirect()->back()
                ->with('error', "Cannot delete: {$activeCount} school(s) are actively using this template.");
        }

        // Nullify references from disabled configs
        $school_template->schoolConfigs()->update(['landing_page_template_id' => null]);

        if ($school_template->thumbnail) {
            Storage::disk('public')->delete($school_template->thumbnail);
        }

        $school_template->delete();

        return redirect()->route('superadmin.school-templates.index')
            ->with('success', 'Template deleted successfully.');
    }

    /**
     * Toggle template active status via AJAX.
     */
    public function toggle(LandingPageTemplate $school_template)
    {
        $school_template->update(['is_active' => !$school_template->is_active]);

        return response()->json([
            'status'  => 'success',
            'message' => $school_template->is_active ? 'Template activated.' : 'Template deactivated.',
            'is_active' => $school_template->is_active,
        ]);
    }
}
