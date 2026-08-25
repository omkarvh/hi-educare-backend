<?php

declare(strict_types=1);

namespace App\Apps\Tools\QuestionPaperGenerator\Controllers;

use App\Apps\Tools\QuestionPaperGenerator\Models\QpQuestion;
use App\Apps\Tools\QuestionPaperGenerator\Services\QuestionBankService;
use App\Http\Controllers\Controller;
use App\Models\SchoolClass;
use App\Models\Subject;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class QPGQuestionController extends Controller
{
    public function __construct(private readonly QuestionBankService $service) {}

    public function index(Request $request): View
    {
        // The index is a FILTER (default "All Subjects"), so it keeps the full
        // subject list rather than the class-dependent narrowing the create/edit
        // forms use.
        $classes = SchoolClass::orderedByLevel()->get();
        $subjects = Subject::orderBy('name')->get();
        return view('apps.tools.question-paper-generator.questions.index', compact('classes', 'subjects'));
    }

    /**
     * Classes with their per-class subjects (class_subject pivot), plus a
     * { classId: [{id,name}] } map for the dependent Subject dropdown — so a
     * Subject select only ever shows the chosen class's subjects.
     *
     * @return array{0:\Illuminate\Support\Collection,1:\Illuminate\Support\Collection}
     */
    private function classesWithSubjects(): array
    {
        $classes = SchoolClass::orderedByLevel()
            ->with(['subjects' => fn ($q) => $q->orderBy('name')])
            ->get();

        $map = $classes->mapWithKeys(fn ($c) => [
            $c->id => $c->subjects->map(fn ($s) => ['id' => $s->id, 'name' => $s->name])->values(),
        ]);

        return [$classes, $map];
    }

    public function getData(Request $request): JsonResponse
    {
        $result = $this->service->getFilteredQuestions($request->all());
        return response()->json($result);
    }

    public function create(): View
    {
        [$classes, $classSubjects] = $this->classesWithSubjects();
        return view('apps.tools.question-paper-generator.questions.create', compact('classes', 'classSubjects'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'class_id'         => 'required|integer|exists:school_classes,id',
            'subject_id'       => 'required|integer|exists:subjects,id',
            'question_type'    => 'required|string',
            'question_text_en' => 'required|string',
            'marks'            => 'required|numeric|min:0.5',
            'difficulty'       => 'required|in:easy,medium,hard',
            'chapter'          => 'nullable|string|max:255',
            'bloom_level'      => 'nullable|string',
            'options'          => 'nullable|array',
            'options.*.option_text_en' => 'nullable|string',
            'options.*.is_correct'     => 'nullable|boolean',
        ]);

        $validated['created_by'] = $request->user()->id;
        $validated['school_id'] = $request->user()->school_id;

        $this->service->createQuestion($validated, $validated['options'] ?? []);

        return redirect()->route('school.apps.qpg.questions.index')
            ->with('success', 'Question created successfully.');
    }

    public function edit(QpQuestion $question): View
    {
        $question->load('options');
        [$classes, $classSubjects] = $this->classesWithSubjects();
        return view('apps.tools.question-paper-generator.questions.create', compact('question', 'classes', 'classSubjects'));
    }

    public function update(Request $request, QpQuestion $question): RedirectResponse
    {
        $validated = $request->validate([
            'class_id'         => 'required|integer|exists:school_classes,id',
            'subject_id'       => 'required|integer|exists:subjects,id',
            'question_type'    => 'required|string',
            'question_text_en' => 'required|string',
            'marks'            => 'required|numeric|min:0.5',
            'difficulty'       => 'required|in:easy,medium,hard',
            'chapter'          => 'nullable|string|max:255',
            'bloom_level'      => 'nullable|string',
            'options'          => 'nullable|array',
            'options.*.option_text_en' => 'nullable|string',
            'options.*.is_correct'     => 'nullable|boolean',
        ]);

        $this->service->updateQuestion($question, $validated, $validated['options'] ?? []);

        return redirect()->route('school.apps.qpg.questions.index')
            ->with('success', 'Question updated successfully.');
    }

    public function destroy(QpQuestion $question): RedirectResponse
    {
        $this->service->deleteQuestion($question);
        return redirect()->route('school.apps.qpg.questions.index')
            ->with('success', 'Question deleted.');
    }
}
