<?php

declare(strict_types=1);

namespace App\Apps\Tools\QuestionPaperGenerator\Controllers;

use App\Apps\Tools\QuestionPaperGenerator\Models\QpPaper;
use App\Apps\Tools\QuestionPaperGenerator\Models\QpQuestion;
use App\Apps\Tools\QuestionPaperGenerator\Models\QpTemplate;
use App\Apps\Tools\QuestionPaperGenerator\Services\PaperBuilderService;
use App\Http\Controllers\Controller;
use App\Models\SchoolClass;
use App\Models\Subject;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class QPGPaperController extends Controller
{
    public function __construct(private readonly PaperBuilderService $builder) {}

    public function index(Request $request): View
    {
        $papers = QpPaper::with(['subject', 'schoolClass', 'generator'])
            ->orderBy('created_at', 'desc')
            ->paginate(20);
        return view('apps.tools.question-paper-generator.papers.index', compact('papers'));
    }

    /** Step 1: Paper Setup */
    public function create(): View
    {
        $classes = SchoolClass::orderBy('name')->get();
        $subjects = Subject::orderBy('name')->get();
        $templates = QpTemplate::where(function ($q) {
            $q->whereNull('school_id')->orWhere('school_id', auth()->user()->school_id);
        })->get();
        return view('apps.tools.question-paper-generator.papers.wizard.step1-setup', compact('classes', 'subjects', 'templates'));
    }

    public function storeSetup(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'title'            => 'required|string|max:500',
            'class_id'         => 'required|integer|exists:school_classes,id',
            'subject_id'       => 'required|integer|exists:subjects,id',
            'exam_type'        => 'nullable|string|max:100',
            'total_marks'      => 'required|integer|min:1',
            'duration_minutes' => 'nullable|integer|min:1',
            'template_id'      => 'nullable|integer|exists:apps_qp_templates,id',
            'instructions_en'  => 'nullable|string',
        ]);

        $paper = $this->builder->createPaper($data);
        return redirect()->route('school.apps.qpg.papers.sections', $paper);
    }

    /** Step 2: Section Builder */
    public function sections(QpPaper $paper): View
    {
        $paper->load('sections');
        return view('apps.tools.question-paper-generator.papers.wizard.step2-sections', compact('paper'));
    }

    public function storeSections(Request $request, QpPaper $paper): RedirectResponse
    {
        $data = $request->validate([
            'sections'                        => 'required|array|min:1',
            'sections.*.section_label'        => 'required|string|max:10',
            'sections.*.section_title_en'     => 'nullable|string|max:255',
            'sections.*.question_type'        => 'nullable|string',
            'sections.*.marks_per_question'   => 'required|numeric|min:0.5',
            'sections.*.question_count'       => 'required|integer|min:1',
            'sections.*.instructions_en'      => 'nullable|string',
        ]);

        $this->builder->saveSections($paper, $data['sections']);

        $validation = $this->builder->validateMarks($paper);
        if (!$validation['valid']) {
            return back()->with('warning', $validation['message']);
        }

        return redirect()->route('school.apps.qpg.papers.pick-questions', $paper);
    }

    /** Step 3: Pick Questions */
    public function pickQuestions(QpPaper $paper): View
    {
        $paper->load('sections.paperQuestions');
        $questions = QpQuestion::active()
            ->where('class_id', $paper->class_id)
            ->where('subject_id', $paper->subject_id)
            ->with('options')
            ->orderBy('chapter')
            ->orderBy('question_type')
            ->get();

        return view('apps.tools.question-paper-generator.papers.wizard.step3-questions', compact('paper', 'questions'));
    }

    public function storeQuestions(Request $request, QpPaper $paper): RedirectResponse
    {
        $data = $request->validate([
            'assignments'                => 'required|array',
            'assignments.*.section_id'   => 'required|integer',
            'assignments.*.question_ids' => 'nullable|array',
        ]);

        // Filter out assignments with no questions selected
        $validAssignments = collect($data['assignments'])->filter(function ($a) {
            return !empty($a['question_ids']);
        })->values()->toArray();

        if (empty($validAssignments)) {
            return back()->with('warning', 'Please select at least one question for at least one section.');
        }

        $this->builder->assignQuestions($paper, $validAssignments);
        return redirect()->route('school.apps.qpg.papers.preview', $paper);
    }

    /** Step 4: Preview */
    public function preview(QpPaper $paper): View
    {
        $paper = $this->builder->getPaperForPreview($paper);
        $validation = $this->builder->validateMarks($paper);
        return view('apps.tools.question-paper-generator.papers.wizard.step4-preview', compact('paper', 'validation'));
    }

    public function show(QpPaper $paper): View
    {
        $paper = $this->builder->getPaperForPreview($paper);
        return view('apps.tools.question-paper-generator.papers.wizard.step4-preview', compact('paper'));
    }

    public function destroy(QpPaper $paper): RedirectResponse
    {
        $paper->delete();
        return redirect()->route('school.apps.qpg.papers.index')->with('success', 'Paper deleted.');
    }
}
