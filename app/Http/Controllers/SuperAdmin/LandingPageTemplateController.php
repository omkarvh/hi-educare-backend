<?php

declare(strict_types=1);

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\LandingPageFullTemplate;
use App\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\View\View as BladeView;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Str;

class LandingPageTemplateController extends Controller
{
    /**
     * List all templates + show current mode.
     */
    public function index(): BladeView
    {
        $templates = LandingPageFullTemplate::orderByDesc('is_active')->orderByDesc('updated_at')->get();
        $landingMode = Setting::where('key', 'landing_page_mode')->value('value') ?? 'sections';

        return view('superadmin.landing-page.templates.index', compact('templates', 'landingMode'));
    }

    /**
     * Show the create form (CodeMirror editor).
     */
    public function create(): BladeView
    {
        return view('superadmin.landing-page.templates.editor', [
            'template' => null,
            'defaultHtml' => $this->getStarterHtml(),
        ]);
    }

    /**
     * Store a new template.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'html_content' => 'required|string',
            'description' => 'nullable|string|max:1000',
        ]);

        $validated['slug'] = Str::slug($validated['name']);

        // Ensure unique slug
        $baseSlug = $validated['slug'];
        $counter = 1;
        while (LandingPageFullTemplate::where('slug', $validated['slug'])->exists()) {
            $validated['slug'] = $baseSlug . '-' . $counter;
            $counter++;
        }

        $template = LandingPageFullTemplate::create($validated);

        return redirect()
            ->route('superadmin.landingpage.templates.edit', $template->id)
            ->with('success', 'Template created successfully!');
    }

    /**
     * Show the editor for an existing template.
     */
    public function edit(LandingPageFullTemplate $template): BladeView
    {
        return view('superadmin.landing-page.templates.editor', [
            'template' => $template,
            'defaultHtml' => '',
        ]);
    }

    /**
     * Update an existing template.
     */
    public function update(Request $request, LandingPageFullTemplate $template): RedirectResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'html_content' => 'required|string',
            'description' => 'nullable|string|max:1000',
        ]);

        $template->update($validated);

        return redirect()
            ->route('superadmin.landingpage.templates.edit', $template->id)
            ->with('success', 'Template saved successfully!');
    }

    /**
     * Activate a template (deactivates all others).
     */
    public function activate(LandingPageFullTemplate $template): RedirectResponse
    {
        $template->activate();

        // Also set landing page mode to 'template'
        Setting::updateOrCreate(
            ['key' => 'landing_page_mode'],
            ['value' => 'template']
        );

        return redirect()
            ->route('superadmin.landingpage.templates.index')
            ->with('success', "Template \"{$template->name}\" activated! Landing page mode switched to Full Template.");
    }

    /**
     * Delete a template.
     */
    public function destroy(LandingPageFullTemplate $template): RedirectResponse
    {
        if ($template->is_active) {
            // Switch back to sections mode if the active template is deleted
            Setting::updateOrCreate(
                ['key' => 'landing_page_mode'],
                ['value' => 'sections']
            );
        }

        $template->delete();

        return redirect()
            ->route('superadmin.landingpage.templates.index')
            ->with('success', 'Template deleted successfully.');
    }

    /**
     * Toggle between 'sections' and 'template' landing page mode.
     */
    public function switchMode(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'mode' => 'required|in:sections,template',
        ]);

        // If switching to template mode, ensure at least one active template exists
        if ($validated['mode'] === 'template') {
            $activeTemplate = LandingPageFullTemplate::active()->first();
            if (!$activeTemplate) {
                return redirect()
                    ->back()
                    ->with('error', 'Please activate a template first before switching to Template mode.');
            }
        }

        Setting::updateOrCreate(
            ['key' => 'landing_page_mode'],
            ['value' => $validated['mode']]
        );

        $message = $validated['mode'] === 'template'
            ? 'Switched to Full Template mode. Your custom HTML template is now live.'
            : 'Switched to Section Builder mode. The drag-and-drop sections are now live.';

        return redirect()->back()->with('success', $message);
    }

    /**
     * Import the bundled school-erp-landing.html as a template.
     */
    public function importHtml(): RedirectResponse
    {
        $filePath = base_path('devx/school-erp-landing.html');

        if (!file_exists($filePath)) {
            return redirect()->back()->with('error', 'Template file not found at devx/school-erp-landing.html');
        }

        $htmlContent = file_get_contents($filePath);

        $template = LandingPageFullTemplate::updateOrCreate(
            ['slug' => 'school-erp-landing'],
            [
                'name' => 'School ERP Landing (Imported)',
                'html_content' => $htmlContent,
                'description' => 'Auto-imported from devx/school-erp-landing.html — Full page template with hero, features, stats, testimonials, and footer.',
            ]
        );

        return redirect()
            ->route('superadmin.landingpage.templates.edit', $template->id)
            ->with('success', 'Template imported successfully! Review and activate when ready.');
    }

    /**
     * Render a live preview of the template HTML via AJAX.
     */
    public function preview(Request $request): string
    {
        $htmlContent = $request->input('html_content', '');

        // Return the raw HTML for iframe preview
        return $htmlContent;
    }

    /**
     * Get starter HTML for new templates.
     */
    private function getStarterHtml(): string
    {
        return <<<'HTML'
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My School ERP — The All-in-One School Management Solution</title>
    <meta name="description" content="Complete school management ERP with 50+ modules, mobile apps, and more.">
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body { font-family: system-ui, -apple-system, sans-serif; color: #1a1a2e; }
        nav { padding: 20px 40px; display: flex; align-items: center; justify-content: space-between; background: #fff; box-shadow: 0 2px 10px rgba(0,0,0,.05); }
        .logo { font-size: 24px; font-weight: 900; }
        .logo span { color: #FF6B2B; }
        .nav-links { display: flex; gap: 24px; list-style: none; }
        .nav-links a { font-size: 14px; font-weight: 600; color: #333; text-decoration: none; }
        .hero { min-height: 80vh; display: flex; align-items: center; justify-content: center; text-align: center; padding: 60px 20px; background: linear-gradient(135deg, #f8f9ff, #fff); }
        .hero h1 { font-size: 48px; font-weight: 900; margin-bottom: 16px; }
        .hero h1 span { color: #FF6B2B; }
        .hero p { font-size: 18px; color: #666; max-width: 600px; margin: 0 auto 32px; }
        .btn { display: inline-block; padding: 14px 32px; border-radius: 50px; font-weight: 700; text-decoration: none; }
        .btn-primary { background: #FF6B2B; color: #fff; }
        footer { background: #1a202c; color: #ccc; padding: 40px; text-align: center; font-size: 14px; }
    </style>
</head>
<body>
    <nav>
        <div class="logo">School<span>ERP</span></div>
        <ul class="nav-links">
            <li><a href="#features">Features</a></li>
            <li><a href="#pricing">Pricing</a></li>
            <li><a href="/login">Login</a></li>
        </ul>
    </nav>

    <section class="hero">
        <div>
            <h1>The <span>Ultimate</span> School ERP</h1>
            <p>Manage your entire school from one platform. Students, fees, attendance, exams, and more.</p>
            <a href="/register" class="btn btn-primary">Get Started Free</a>
        </div>
    </section>

    <footer>
        <p>&copy; 2026 SchoolERP. All Rights Reserved.</p>
    </footer>
</body>
</html>
HTML;
    }
}
