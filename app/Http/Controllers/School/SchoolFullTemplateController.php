<?php

declare(strict_types=1);

namespace App\Http\Controllers\School;

use App\Http\Controllers\Controller;
use App\Models\SchoolFullTemplate;
use App\Models\SchoolLandingConfig;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\View\View as BladeView;
use Illuminate\Http\RedirectResponse;

class SchoolFullTemplateController extends Controller
{
    /**
     * List all templates for the current school + show current mode.
     */
    public function index(): BladeView
    {
        $school = Auth::user()->school;
        $config = $school->landingConfig ?? new SchoolLandingConfig();
        $templates = SchoolFullTemplate::orderByDesc('is_active')
            ->orderByDesc('updated_at')
            ->get();

        $websiteMode = $config->website_mode ?? 'theme';

        return view('school.landing-page.templates.index', compact('templates', 'websiteMode', 'school', 'config'));
    }

    /**
     * Show the create form (CodeMirror editor).
     */
    public function create(): BladeView
    {
        $school = Auth::user()->school;

        return view('school.landing-page.templates.editor', [
            'template' => null,
            'defaultHtml' => $this->getStarterHtml($school),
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

        $school = Auth::user()->school;
        $validated['school_id'] = $school->id;
        $validated['slug'] = Str::slug($validated['name']);

        // Ensure unique slug within school
        $baseSlug = $validated['slug'];
        $counter = 1;
        while (
            SchoolFullTemplate::withoutGlobalScopes()
                ->where('school_id', $school->id)
                ->where('slug', $validated['slug'])
                ->exists()
        ) {
            $validated['slug'] = $baseSlug . '-' . $counter;
            $counter++;
        }

        $template = SchoolFullTemplate::create($validated);

        return redirect()
            ->route('school.landing-page.templates.edit', $template->id)
            ->with('success', 'Template created successfully!');
    }

    /**
     * Show the editor for an existing template.
     */
    public function edit(SchoolFullTemplate $template): BladeView
    {
        return view('school.landing-page.templates.editor', [
            'template' => $template,
            'defaultHtml' => '',
        ]);
    }

    /**
     * Update an existing template.
     */
    public function update(Request $request, SchoolFullTemplate $template): RedirectResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'html_content' => 'required|string',
            'description' => 'nullable|string|max:1000',
        ]);

        $template->update($validated);

        return redirect()
            ->route('school.landing-page.templates.edit', $template->id)
            ->with('success', 'Template saved successfully!');
    }

    /**
     * Activate a template (deactivates all others for this school).
     */
    public function activate(SchoolFullTemplate $template): RedirectResponse
    {
        $template->activate();

        // Also set website mode to 'template'
        $school = Auth::user()->school;
        $config = $school->landingConfig;

        if ($config) {
            $config->update(['website_mode' => 'template']);
        } else {
            SchoolLandingConfig::create([
                'school_id' => $school->id,
                'is_enabled' => true,
                'website_mode' => 'template',
            ]);
        }

        return redirect()
            ->route('school.landing-page.templates.index')
            ->with('success', "Template \"{$template->name}\" activated! Website mode switched to Full Template.");
    }

    /**
     * Delete a template.
     */
    public function destroy(SchoolFullTemplate $template): RedirectResponse
    {
        $school = Auth::user()->school;

        if ($template->is_active) {
            // Switch back to theme mode if the active template is deleted
            $config = $school->landingConfig;
            if ($config) {
                $config->update(['website_mode' => 'theme']);
            }
        }

        $template->delete();

        return redirect()
            ->route('school.landing-page.templates.index')
            ->with('success', 'Template deleted successfully.');
    }

    /**
     * Toggle between 'theme' and 'template' website mode.
     */
    public function switchMode(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'mode' => 'required|in:theme,template',
        ]);

        $school = Auth::user()->school;
        $config = $school->landingConfig;

        // If switching to template mode, ensure at least one active template exists
        if ($validated['mode'] === 'template') {
            $activeTemplate = SchoolFullTemplate::active()->first();
            if (!$activeTemplate) {
                return redirect()
                    ->back()
                    ->with('error', 'Please activate a template first before switching to Template mode.');
            }
        }

        if ($config) {
            $config->update(['website_mode' => $validated['mode']]);
        } else {
            SchoolLandingConfig::create([
                'school_id' => $school->id,
                'is_enabled' => true,
                'website_mode' => $validated['mode'],
            ]);
        }

        $message = $validated['mode'] === 'template'
            ? 'Switched to Full Template mode. Your custom HTML template is now live.'
            : 'Switched to Theme mode. The selected theme is now live.';

        return redirect()->back()->with('success', $message);
    }

    /**
     * Render a live preview of the template HTML via AJAX.
     */
    public function preview(Request $request): string
    {
        $htmlContent = $request->input('html_content', '');

        return $htmlContent;
    }

    /**
     * Get starter HTML for new templates (school-specific).
     *
     * @param \App\Models\School $school
     */
    private function getStarterHtml(mixed $school): string
    {
        $schoolName = e($school->name ?? 'My School');
        $currentYear = date('Y');

        return <<<HTML
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{$schoolName} — Welcome</title>
    <meta name="description" content="Welcome to {$schoolName}. Empowering students with knowledge, values, and skills.">
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body { font-family: system-ui, -apple-system, sans-serif; color: #1a1a2e; }
        nav { padding: 20px 40px; display: flex; align-items: center; justify-content: space-between; background: #fff; box-shadow: 0 2px 10px rgba(0,0,0,.05); }
        .logo { font-size: 24px; font-weight: 900; }
        .logo span { color: #1a56db; }
        .nav-links { display: flex; gap: 24px; list-style: none; }
        .nav-links a { font-size: 14px; font-weight: 600; color: #333; text-decoration: none; }
        .hero { min-height: 80vh; display: flex; align-items: center; justify-content: center; text-align: center; padding: 60px 20px; background: linear-gradient(135deg, #f0f4ff, #fff); }
        .hero h1 { font-size: 48px; font-weight: 900; margin-bottom: 16px; }
        .hero h1 span { color: #1a56db; }
        .hero p { font-size: 18px; color: #666; max-width: 600px; margin: 0 auto 32px; }
        .btn { display: inline-block; padding: 14px 32px; border-radius: 50px; font-weight: 700; text-decoration: none; }
        .btn-primary { background: #1a56db; color: #fff; }
        footer { background: #1a202c; color: #ccc; padding: 40px; text-align: center; font-size: 14px; }
    </style>
</head>
<body>
    <nav>
        <div class="logo">{$schoolName}</div>
        <ul class="nav-links">
            <li><a href="#about">About</a></li>
            <li><a href="#contact">Contact</a></li>
            <li><a href="/login">Login</a></li>
        </ul>
    </nav>

    <section class="hero">
        <div>
            <h1>Welcome to <span>{$schoolName}</span></h1>
            <p>Empowering students with knowledge, values, and skills for a brighter tomorrow.</p>
            <a href="/login" class="btn btn-primary">Parent / Student Login</a>
        </div>
    </section>

    <footer>
        <p>&copy; {$currentYear} {$schoolName}. All Rights Reserved.</p>
    </footer>
</body>
</html>
HTML;
    }
}
