<?php

declare(strict_types=1);

namespace App\Apps\Tools\QuestionPaperGenerator\Controllers;

use App\Apps\Tools\QuestionPaperGenerator\Models\QpPaper;
use App\Apps\Tools\QuestionPaperGenerator\Models\QpPaperSection;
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
        // Server-side filtering + pagination so the archive scales to thousands
        // of papers (a client-side DataTable would ship every row to the browser).
        $sortable = ['created_at', 'title', 'total_marks'];
        $sort = in_array($request->input('sort'), $sortable, true) ? $request->input('sort') : 'created_at';
        $dir  = $request->input('dir') === 'asc' ? 'asc' : 'desc';

        $papers = QpPaper::with(['subject', 'schoolClass', 'generator'])
            ->when($request->filled('q'), fn ($x) => $x->where('title', 'like', '%' . $request->q . '%'))
            ->when($request->filled('class_id'), fn ($x) => $x->where('class_id', $request->class_id))
            ->when($request->filled('subject_id'), fn ($x) => $x->where('subject_id', $request->subject_id))
            ->when($request->input('status') === 'generated', fn ($x) => $x->whereNotNull('pdf_path'))
            ->when($request->input('status') === 'draft', fn ($x) => $x->whereNull('pdf_path'))
            ->orderBy($sort, $dir)
            ->paginate(20)
            ->withQueryString();

        $classes  = SchoolClass::orderedByLevel()->get();
        $subjects = Subject::orderBy('name')->get();

        return view('apps.tools.question-paper-generator.papers.index', compact('papers', 'classes', 'subjects', 'sort', 'dir'));
    }

    /** Step 1: Paper Setup (create) */
    public function create(): View
    {
        return view('apps.tools.question-paper-generator.papers.wizard.step1-setup', $this->setupFormData());
    }

    /** Step 1: Paper Setup (edit an existing paper's details). */
    public function editSetup(QpPaper $paper): View
    {
        return view(
            'apps.tools.question-paper-generator.papers.wizard.step1-setup',
            $this->setupFormData() + ['paper' => $paper]
        );
    }

    public function storeSetup(Request $request): RedirectResponse
    {
        $paper = $this->builder->createPaper($this->validateSetup($request));

        return redirect()->route('school.apps.qpg.papers.sections', $paper)
            ->with('success', 'Paper created — now configure its sections.');
    }

    public function updateSetup(Request $request, QpPaper $paper): RedirectResponse
    {
        $this->builder->updatePaper($paper, $this->validateSetup($request));

        return redirect()->route('school.apps.qpg.papers.sections', $paper)
            ->with('success', 'Paper details updated.');
    }

    /** @return array<string, mixed> */
    private function validateSetup(Request $request): array
    {
        return $request->validate([
            'title'            => 'required|string|max:500',
            'class_id'         => 'required|integer|exists:school_classes,id',
            'subject_id'       => 'required|integer|exists:subjects,id',
            'exam_type'        => 'nullable|string|max:100',
            'total_marks'      => 'required|integer|min:1',
            'duration_minutes' => 'nullable|integer|min:1',
            'template_id'      => 'nullable|integer|exists:apps_qp_templates,id',
            'instructions_en'  => 'nullable|string',
        ]);
    }

    /**
     * Shared data for the setup form (create + edit): classes with their
     * per-class subjects, templates, and the class→subjects map.
     *
     * @return array<string, mixed>
     */
    private function setupFormData(): array
    {
        $classes = SchoolClass::orderedByLevel()
            ->with(['subjects' => fn ($q) => $q->orderBy('name')])
            ->get();

        $templates = QpTemplate::where(function ($q) {
            $q->whereNull('school_id')->orWhere('school_id', auth()->user()->school_id);
        })->get();

        // Subjects are per-class (class_subject pivot), so the Subject dropdown is
        // driven off the chosen Class. Shape: { classId: [{id, name}, …] }.
        $classSubjects = $classes->mapWithKeys(fn ($c) => [
            $c->id => $c->subjects->map(fn ($s) => ['id' => $s->id, 'name' => $s->name])->values(),
        ]);

        return compact('classes', 'templates', 'classSubjects');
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

    /** Auto-pick questions for every section (type + count, optional difficulty/chapter). */
    public function autoAssign(Request $request, QpPaper $paper): RedirectResponse
    {
        $data = $request->validate([
            'difficulty' => 'nullable|in:easy,medium,hard',
            'chapter'    => 'nullable|string|max:255',
        ]);

        $summary = $this->builder->autoAssign(
            $paper,
            $data['difficulty'] ?? null,
            $data['chapter'] ?? null
        );

        $short = collect($summary)->filter(fn ($s) => $s['picked'] < $s['requested']);

        $message = 'Auto-picked questions for ' . count($summary) . ' section(s).';
        if ($short->isNotEmpty()) {
            $message .= ' Short on: ' . $short->map(fn ($s) => "Section {$s['section']} ({$s['picked']}/{$s['requested']})")->implode(', ')
                . ' — not enough matching questions in the bank.';
        }

        return redirect()->route('school.apps.qpg.papers.pick-questions', $paper)
            ->with($short->isNotEmpty() ? 'warning' : 'success', $message);
    }

    /** Rich per-section auto-fill: N easy / M medium / K hard, appended. */
    public function autoFillSection(Request $request, QpPaper $paper, QpPaperSection $section): RedirectResponse
    {
        abort_unless((int) $section->paper_id === (int) $paper->id, 404);

        $data = $request->validate([
            'easy'    => 'nullable|integer|min:0|max:100',
            'medium'  => 'nullable|integer|min:0|max:100',
            'hard'    => 'nullable|integer|min:0|max:100',
            'chapter' => 'nullable|string|max:255',
        ]);

        $bands = ['easy' => $data['easy'] ?? 0, 'medium' => $data['medium'] ?? 0, 'hard' => $data['hard'] ?? 0];

        if (array_sum($bands) === 0) {
            return back()->with('warning', 'Enter how many Easy / Medium / Hard questions to pull for Section ' . $section->section_label . '.');
        }

        $summary = $this->builder->autoFillSection($paper, $section, $bands, $data['chapter'] ?? null);

        $added = array_sum(array_column($summary, 'picked'));
        $short = collect($summary)->filter(fn ($b) => $b['short'] > 0);

        $message = "Added {$added} question(s) to Section {$section->section_label}.";
        if ($short->isNotEmpty()) {
            $message .= ' Short on: ' . $short->map(fn ($b, $band) => ucfirst($band) . " ({$b['picked']}/{$b['requested']})")->implode(', ')
                . ' — not enough matching questions in the bank.';
        }

        return redirect()->route('school.apps.qpg.papers.pick-questions', $paper)
            ->with($short->isNotEmpty() ? 'warning' : 'success', $message);
    }

    /** Empty one section's questions (undo an auto-fill), keep the section. */
    public function clearSection(QpPaper $paper, QpPaperSection $section): RedirectResponse
    {
        abort_unless((int) $section->paper_id === (int) $paper->id, 404);

        $removed = $this->builder->clearPaperSection($paper, $section);

        return redirect()->route('school.apps.qpg.papers.pick-questions', $paper)
            ->with('success', $removed === 0
                ? "Section {$section->section_label} was already empty."
                : "Removed {$removed} question(s) from Section {$section->section_label}.");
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
