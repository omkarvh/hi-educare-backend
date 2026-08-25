<?php

declare(strict_types=1);

namespace App\Apps\Tools\QuestionPaperGenerator\Controllers;

use App\Apps\Tools\QuestionPaperGenerator\Models\QpTemplate;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class QPGTemplateController extends Controller
{
    public function index(): View
    {
        $templates = QpTemplate::where(function ($q) {
            $q->whereNull('school_id')->orWhere('school_id', auth()->user()->school_id);
        })->orderByDesc('is_default')->orderBy('name')->get();

        return view('apps.tools.question-paper-generator.templates.index', compact('templates'));
    }

    public function create(): View
    {
        $config = $this->defaultConfig();
        return view('apps.tools.question-paper-generator.templates.form', compact('config'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name'       => 'required|string|max:255',
            'style_type' => 'required|string|in:cbse,unit_test',
        ]);

        $config = $this->buildConfigFromRequest($request);

        QpTemplate::create([
            'school_id'  => auth()->user()->school_id,
            'name'       => $data['name'],
            'style_type' => $data['style_type'],
            'config'     => $config,
            'is_default' => false,
        ]);

        return redirect()->route('school.apps.qpg.templates.index')
            ->with('success', 'Template created successfully.');
    }

    public function show(QpTemplate $template): View
    {
        return view('apps.tools.question-paper-generator.templates.show', compact('template'));
    }

    public function edit(QpTemplate $template): View
    {
        $config = $template->config ?? $this->defaultConfig();
        return view('apps.tools.question-paper-generator.templates.form', compact('template', 'config'));
    }

    public function update(Request $request, QpTemplate $template): RedirectResponse
    {
        // Only allow editing school-owned templates
        if ($template->school_id !== null && $template->school_id !== auth()->user()->school_id) {
            return back()->with('error', 'You cannot edit this template.');
        }

        $data = $request->validate([
            'name'       => 'required|string|max:255',
            'style_type' => 'required|string|in:cbse,unit_test',
        ]);

        $config = $this->buildConfigFromRequest($request);

        // If it's a system template (school_id null), clone it instead
        if ($template->school_id === null) {
            QpTemplate::create([
                'school_id'  => auth()->user()->school_id,
                'name'       => $data['name'] . ' (Custom)',
                'style_type' => $data['style_type'],
                'config'     => $config,
                'is_default' => false,
            ]);
            return redirect()->route('school.apps.qpg.templates.index')
                ->with('success', 'System template cloned with your customizations.');
        }

        $template->update([
            'name'       => $data['name'],
            'style_type' => $data['style_type'],
            'config'     => $config,
        ]);

        return redirect()->route('school.apps.qpg.templates.index')
            ->with('success', 'Template updated successfully.');
    }

    public function destroy(QpTemplate $template): RedirectResponse
    {
        if ($template->school_id === null) {
            return back()->with('error', 'Cannot delete system templates.');
        }
        if ($template->school_id !== auth()->user()->school_id) {
            return back()->with('error', 'You cannot delete this template.');
        }

        $template->delete();
        return redirect()->route('school.apps.qpg.templates.index')
            ->with('success', 'Template deleted.');
    }

    public function preview(QpTemplate $template): View
    {
        $config = $template->config ?? $this->defaultConfig();
        return view('apps.tools.question-paper-generator.templates.preview', compact('template', 'config'));
    }

    private function defaultConfig(): array
    {
        return [
            'cover_page'   => ['show' => true, 'logo_position' => 'left', 'show_watermark' => false],
            'typography'   => ['font_family' => 'Times New Roman', 'question_font_size' => 11, 'heading_font_size' => 13, 'line_spacing' => 1.5],
            'language'     => ['bilingual_layout' => 'stacked'],
            'sections'     => ['show_marks_breakup_header' => true, 'show_per_section_instructions' => true, 'page_break_between_sections' => false, 'answer_space' => true],
            'student_info' => ['show' => true],
            'footer'       => ['show_page_numbers' => true],
            'colors'       => ['header_bg' => '#1a3c5e', 'header_text' => '#ffffff', 'section_divider' => '#1a3c5e', 'body_text' => '#000000'],
        ];
    }

    private function buildConfigFromRequest(Request $request): array
    {
        return [
            'cover_page' => [
                'show'           => (bool) $request->input('cover_page_show', true),
                'logo_position'  => $request->input('cover_page_logo_position', 'left'),
                'show_watermark' => (bool) $request->input('cover_page_watermark', false),
            ],
            'typography' => [
                'font_family'        => $request->input('typography_font', 'Times New Roman'),
                'question_font_size' => (int) $request->input('typography_question_size', 11),
                'heading_font_size'  => (int) $request->input('typography_heading_size', 13),
                'line_spacing'       => (float) $request->input('typography_line_spacing', 1.5),
            ],
            'language' => [
                'bilingual_layout' => $request->input('language_layout', 'stacked'),
            ],
            'sections' => [
                'show_marks_breakup_header'     => (bool) $request->input('sections_show_marks', true),
                'show_per_section_instructions'  => (bool) $request->input('sections_show_instructions', true),
                'page_break_between_sections'    => (bool) $request->input('sections_page_break', false),
                'answer_space'                   => (bool) $request->input('sections_answer_space', false),
            ],
            'student_info' => [
                'show' => (bool) $request->input('student_info_show', true),
            ],
            'footer' => [
                'show_page_numbers' => (bool) $request->input('footer_page_numbers', true),
            ],
            'colors' => [
                'header_bg'       => $request->input('color_header_bg', '#1a3c5e'),
                'header_text'     => $request->input('color_header_text', '#ffffff'),
                'section_divider' => $request->input('color_section_divider', '#1a3c5e'),
                'body_text'       => $request->input('color_body_text', '#000000'),
            ],
        ];
    }
}
