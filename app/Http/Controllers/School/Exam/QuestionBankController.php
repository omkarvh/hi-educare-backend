<?php

namespace App\Http\Controllers\School\Exam;

use App\Http\Controllers\Controller;
use App\Models\QuestionBank;
use App\Models\QuestionTopic;
use App\Models\SchoolClass;
use App\Models\Subject;
use App\Services\OnlineExam\DifficultyRegistry;
use App\Services\OnlineExam\QuestionAttachmentService;
use App\Services\OnlineExam\QuestionImportService;
use App\Services\OnlineExam\QuestionPayloadBuilder;
use App\Services\OnlineExam\QuestionTypeRegistry;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Rap2hpoutre\FastExcel\FastExcel;
use Illuminate\Support\Str;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Reader\Exception as ReaderException;
use Illuminate\Support\Facades\Log;
use Yajra\DataTables\Facades\DataTables;

class QuestionBankController extends Controller
{
    public function __construct(
        private readonly QuestionTypeRegistry $types,
        private readonly DifficultyRegistry $difficulty,
        private readonly QuestionPayloadBuilder $payloads,
        private readonly QuestionAttachmentService $attachments,
        private readonly QuestionImportService $importer,
    ) {
    }

    public function index()
    {
        Gate::authorize('viewAny', QuestionBank::class);

        return view('school.exam.question_bank.index', array_merge(
            $this->filterOptions(),
            ['stats' => $this->headlineStats()]
        ));
    }

    /**
     * Headline counts for the status strip. One aggregate pass over the
     * (school-scoped) bank — cheap, and it stays honest as the bank grows
     * because it never loads a row.
     *
     * @return array<string, int>
     */
    private function headlineStats(): array
    {
        $agg = QuestionBank::query()
            ->selectRaw('COUNT(*) as total')
            ->selectRaw('COUNT(DISTINCT question_type) as type_count')
            ->selectRaw('COALESCE(SUM(marks), 0) as total_marks')
            ->selectRaw('SUM(CASE WHEN usage_count > 0 THEN 1 ELSE 0 END) as used')
            ->selectRaw('SUM(CASE WHEN usage_count = 0 THEN 1 ELSE 0 END) as unused')
            // A draft is a question that exists but is not available to papers.
            // Counted separately from "never used": a published question nobody
            // has put on a paper yet is finished work waiting for a use, while a
            // draft is unfinished work — the tile conflated the two.
            ->selectRaw('SUM(CASE WHEN is_active = 0 THEN 1 ELSE 0 END) as drafts')
            ->first();

        return [
            'total'       => (int) ($agg->total ?? 0),
            'type_count'  => (int) ($agg->type_count ?? 0),
            'total_marks' => (int) ($agg->total_marks ?? 0),
            'used'        => (int) ($agg->used ?? 0),
            'unused'      => (int) ($agg->unused ?? 0),
            'drafts'      => (int) ($agg->drafts ?? 0),
        ];
    }

    /**
     * Everything the filter rail and the authoring form need to describe
     * themselves. Shared by index/create/edit so the three cannot drift.
     *
     * @return array<string, mixed>
     */
    private function filterOptions(): array
    {
        $schoolId = Auth::user()->school_id;

        return [
            'classes'      => SchoolClass::orderedByLevel()->get(),
            'subjects'     => Subject::orderBy('name')->get(),
            // Lets the Subject filter follow the Class filter (see index view).
            'subjectClassMap' => Subject::classMembershipMap(),
            // `parent.parent` so a sub-topic renders its whole path —
            // fullName() only walks ancestors that are loaded, and two
            // sub-topics named "Introduction" are otherwise identical rows.
            'topics'       => QuestionTopic::with('parent.parent')->orderBy('position')->orderBy('name')->get(),
            'typeOptions'  => $this->types->options(),
            'bandOptions'  => $this->difficulty->options($schoolId),
            'typeSchemas'  => collect($this->types->all())
                ->map(fn ($t) => ['label' => $t->label(), 'schema' => $t->schema(), 'auto' => $t->isAutoGradable()])
                ->all(),
        ];
    }

    public function getData(Request $request)
    {
        Gate::authorize('viewAny', QuestionBank::class);

        // Server-side filtering. The old version pulled the whole bank and let
        // DataTables search it client-side, which stops being usable at a few
        // thousand questions — and a real bank is tens of thousands.
        $questions = QuestionBank::with(['schoolClass', 'subject', 'topic'])
            ->withCount('attachments')
            ->when($request->filled('question_type'), fn ($q) => $q->where('question_type', $request->question_type))
            ->when($request->filled('difficulty'), fn ($q) => $q->where('difficulty', $request->difficulty))
            ->when($request->filled('school_class_id'), fn ($q) => $q->where('school_class_id', $request->school_class_id))
            ->when($request->filled('subject_id'), fn ($q) => $q->where('subject_id', $request->subject_id))
            // Expanded to the sub-tree: picking "Algebra" has to show the
            // questions filed under its topics and sub-topics. A literal match
            // on a chapter id returns an empty table, which reads as "no
            // questions here" when the truth is "all of them are one level in".
            // This is also what makes the filter agree with the counts on the
            // Chapters & Topics page, which have always included descendants.
            ->when($request->filled('question_topic_id'), fn ($q) => $q->whereIn(
                'question_topic_id',
                QuestionTopic::expandIds([(int) $request->question_topic_id])
            ))
            ->when($request->filled('calibration_state'), fn ($q) => $q->where('calibration_state', $request->calibration_state))
            ->when($request->filled('only_unused'), fn ($q) => $q->where('usage_count', 0))
            // `filled()` would drop "draft", because "0" is not filled. The
            // whole point of this filter is finding the 0s, so test presence.
            ->when($request->input('state') !== null && $request->input('state') !== '',
                fn ($q) => $q->where('is_active', $request->input('state') === 'published'))
            ->when($request->filled('code'), fn ($q) => $q->where('code', 'like', '%' . $request->code . '%'));

        return DataTables::of($questions)
            ->addColumn('question_preview', fn ($question) => Str::limit(strip_tags($question->question), 80))
            ->addColumn('type_label', fn ($question) => $this->types->has($question->question_type)
                ? $this->types->get($question->question_type)->label()
                : $question->question_type)
            ->addColumn('difficulty_label', fn ($question) => $this->difficulty->label($question->difficulty, $question->school_id))
            ->addColumn('topic_name', fn ($question) => $question->topic?->fullName() ?? '—')
            ->addColumn('class_name', fn ($question) => $question->schoolClass->name ?? '—')
            ->addColumn('subject_name', function ($question) {
                if (!$question->subject) {
                    return '—';
                }

                return $question->subject->subject_code
                    ? $question->subject->name . ' (' . $question->subject->subject_code . ')'
                    : $question->subject->name;
            })
            ->addColumn('usage', fn ($question) => (int) $question->usage_count)
            // State was settable on the form but invisible everywhere else, so a
            // draft looked identical to a live question in the only screen that
            // lists them.
            ->addColumn('state', fn ($question) => $question->is_active
                ? '<span class="qb-state is-published">Published</span>'
                : '<span class="qb-state is-draft">Draft</span>')
            ->addColumn('actions', function ($question) {
                $editUrl = route('school.online-exam.question-bank.edit', $question);
                $cloneUrl = route('school.online-exam.question-bank.clone', $question);
                $deleteUrl = route('school.online-exam.question-bank.destroy', $question);
                $stateUrl = route('school.online-exam.question-bank.toggle-state', $question);

                // Publishing from the row: opening the full editor to flip one
                // flag is what made drafts not worth using.
                $stateBtn = $question->is_active
                    ? '<button type="submit" class="btn btn-xs btn-outline-secondary" title="Move back to draft"><i class="fas fa-eye-slash"></i></button>'
                    : '<button type="submit" class="btn btn-xs btn-success" title="Publish"><i class="fas fa-paper-plane"></i></button>';

                return '
                    <form action="' . $stateUrl . '" method="POST" class="d-inline">' . csrf_field() . $stateBtn . '</form>
                    <a href="' . $editUrl . '" class="btn btn-xs btn-info" title="Edit"><i class="fas fa-edit"></i></a>
                    <form action="' . $cloneUrl . '" method="POST" class="d-inline">' . csrf_field() . '
                        <button type="submit" class="btn btn-xs btn-secondary" title="Duplicate"><i class="fas fa-copy"></i></button>
                    </form>
                    <form action="' . $deleteUrl . '" method="POST" class="d-inline">
                        ' . csrf_field() . method_field('DELETE') . '
                        <button type="submit" class="btn btn-xs btn-danger" title="Delete" onclick="return confirm(\'Delete this question?\')"><i class="fas fa-trash"></i></button>
                    </form>
                ';
            })
            ->rawColumns(['actions', 'state'])
            ->make(true);
    }

    /**
     * Publish a draft, or pull a published question back to draft.
     *
     * Pulling back is safe for papers already built: `assignable()` only gates
     * what can be ADDED to a paper, so a question already on one keeps working.
     * It just stops being offered for new papers and new practice.
     */
    public function toggleState(QuestionBank $questionBank): RedirectResponse
    {
        Gate::authorize('update', $questionBank);

        $questionBank->update(['is_active' => !$questionBank->is_active]);

        return back()->with(
            'success',
            $questionBank->is_active ? 'Question published.' : 'Question moved back to draft.'
        );
    }

    public function create()
    {
        Gate::authorize('create', QuestionBank::class);

        return view('school.exam.question_bank.create', $this->filterOptions());
    }

    /**
     * Duplicate a question, media and all.
     *
     * The everyday way a bank grows: take the question that works, change one
     * number. Doing it by hand meant re-typing every option.
     */
    public function clone(QuestionBank $questionBank)
    {
        Gate::authorize('update', $questionBank);

        $copy = DB::transaction(function () use ($questionBank) {
            $copy = $questionBank->replicate([
                'code', 'usage_count', 'attempt_count', 'observed_difficulty',
                'discrimination_index', 'calibration_state', 'calibrated_at',
            ]);

            // A clone has never been sat, so it inherits no calibration history
            // — carrying the original's stats over would be a lie about data
            // that was gathered on a different question.
            $copy->question = $questionBank->question . ' (copy)';
            $copy->usage_count = 0;
            $copy->created_by = Auth::id();
            $copy->save();

            $this->attachments->copyTo($questionBank, $copy);

            return $copy;
        });

        return redirect()
            ->route('school.online-exam.question-bank.edit', $copy)
            ->with('success', 'Question duplicated — edit the copy below.');
    }

    /**
     * Re-tag many questions' difficulty at once.
     *
     * The bulk action that makes the tag maintainable: after a paper runs, the
     * calibration column tells you which questions were mis-tagged, and this is
     * how you act on twenty of them without opening twenty forms.
     */
    public function bulkDifficulty(Request $request)
    {
        Gate::authorize('create', QuestionBank::class);

        $validated = $request->validate([
            'ids'        => 'required|array|min:1',
            'ids.*'      => 'integer',
            'difficulty' => 'required|string',
        ]);

        $band = $this->difficulty->normalize($validated['difficulty'], Auth::user()->school_id);

        $count = QuestionBank::whereIn('id', $validated['ids'])->update(['difficulty' => $band]);

        return response()->json([
            'message' => "Re-tagged {$count} question(s) as " . $this->difficulty->label($band) . '.',
            'count'   => $count,
        ]);
    }

    public function store(Request $request)
    {
        Gate::authorize('create', QuestionBank::class);

        $validated = $this->validateQuestion($request);

        try {
            $attributes = $this->composeAttributes($request, $validated);
        } catch (\InvalidArgumentException $e) {
            // The type itself rejected the definition — surface its message
            // rather than a generic validation failure, because it says
            // exactly what is wrong ("Blank {{2}} has no accepted answer").
            return back()->withInput()->withErrors(['payload' => $e->getMessage()]);
        }

        $question = DB::transaction(function () use ($attributes, $request) {
            $question = Auth::user()->school->questionBanks()->create($attributes);
            $this->syncAttachments($request, $question);

            return $question;
        });

        return redirect()
            ->route('school.online-exam.question-bank.index')
            ->with('success', 'Question added successfully.');
    }

    public function edit(QuestionBank $questionBank)
    {
        Gate::authorize('update', $questionBank);

        $questionBank->load('attachments');

        return view('school.exam.question_bank.edit', $this->filterOptions() + [
            'question' => $questionBank,
        ]);
    }

    public function update(Request $request, QuestionBank $questionBank)
    {
        Gate::authorize('update', $questionBank);

        $validated = $this->validateQuestion($request);

        try {
            $attributes = $this->composeAttributes($request, $validated);
        } catch (\InvalidArgumentException $e) {
            return back()->withInput()->withErrors(['payload' => $e->getMessage()]);
        }

        DB::transaction(function () use ($questionBank, $attributes, $request) {
            $questionBank->update($attributes);
            $this->syncAttachments($request, $questionBank);
        });

        return redirect()
            ->route('school.online-exam.question-bank.index')
            ->with('success', 'Question updated successfully.');
    }

    /**
     * The fields common to every type. Type-specific input arrives under
     * `payload` and is validated by the type class itself, because only it
     * knows what a valid definition of its own shape looks like.
     *
     * @return array<string, mixed>
     */
    private function validateQuestion(Request $request): array
    {
        return $request->validate([
            'school_class_id'   => 'required|exists:school_classes,id',
            'subject_id'        => 'required|exists:subjects,id',
            'question_topic_id' => 'nullable|exists:question_topics,id',
            'question'          => 'required|string',
            'question_type'     => ['required', 'string', Rule::in($this->types->keys())],
            'marks'             => 'required|numeric|min:0',
            'negative_marks'    => 'nullable|numeric|min:0',
            'difficulty'        => 'nullable|string',
            'solution_html'     => 'nullable|string',
            'hint_html'         => 'nullable|string',
            'tags'              => 'nullable|string',
            'is_active'         => 'nullable|boolean',
            'payload'           => 'nullable|array',
            'attachments.*'     => 'nullable|file|max:102400',
        ]);
    }

    /**
     * Build the full attribute set: common fields + the type's content/answer
     * payload + the legacy MCQ columns that are still dual-written.
     *
     * @param array<string, mixed> $validated
     * @return array<string, mixed>
     * @throws \InvalidArgumentException when the type rejects the definition
     */
    private function composeAttributes(Request $request, array $validated): array
    {
        $typeKey = $validated['question_type'];

        $built = $this->payloads->build($typeKey, (array) $request->input('payload', []));

        $tags = array_values(array_filter(array_map(
            'trim',
            preg_split('/\s*,\s*/', (string) ($validated['tags'] ?? ''), -1, PREG_SPLIT_NO_EMPTY) ?: []
        )));

        return [
            'school_class_id'   => $validated['school_class_id'],
            'subject_id'        => $validated['subject_id'],
            'question_topic_id' => $validated['question_topic_id'] ?? null,
            'question'          => $validated['question'],
            'question_type'     => $typeKey,
            'content'           => $built['content'],
            'answer_key'        => $built['answer_key'],
            'marks'             => $validated['marks'],
            'negative_marks'    => $validated['negative_marks'] ?? 0,
            'difficulty'        => $this->difficulty->normalize(
                $validated['difficulty'] ?? null,
                Auth::user()->school_id
            ),
            'solution_html'     => $validated['solution_html'] ?? null,
            'hint_html'         => $validated['hint_html'] ?? null,
            'tags'              => $tags,
            'is_active'         => (bool) ($validated['is_active'] ?? true),
            'created_by'        => Auth::id(),
        ] + $this->payloads->legacyColumns($typeKey, $built['content'], $built['answer_key']);
    }

    /** Uploads to add, plus any existing attachment the author removed. */
    private function syncAttachments(Request $request, QuestionBank $question): void
    {
        foreach ((array) $request->input('remove_attachments', []) as $attachmentId) {
            $question->attachments()->whereKey($attachmentId)->get()->each->delete();
        }

        foreach ((array) $request->file('attachments', []) as $file) {
            if ($file) {
                $this->attachments->store($question, $file);
            }
        }
    }

    public function destroy(QuestionBank $questionBank)
    {
        Gate::authorize('delete', $questionBank);

        // Block deletion if this question is used in any online exam
        $usedInExams = DB::table('online_exam_questions')
            ->where('question_bank_id', $questionBank->id)
            ->exists();

        if ($usedInExams) {
            return back()->with('error', 'Cannot delete this question because it is used in one or more online exams. Remove it from those exams first.');
        }

        $questionBank->delete();
        return back()->with('success', 'Question deleted successfully.');
    }

    /**
     * Show the form for bulk question upload.
     */
    public function createBulkUpload()
    {
        Gate::authorize('create', QuestionBank::class);

        $school = Auth::user()->school;

        return view('school.exam.question_bank.bulk-upload', [
            'classes'     => SchoolClass::where('school_id', $school->id)->orderedByLevel()->get(),
            'subjects'    => Subject::where('school_id', $school->id)->get(),
            'typeOptions' => $this->types->options(),
            'bandOptions' => $this->difficulty->options($school->id),
        ]);
    }

    /**
     * Download the CSV template.
     *
     * The template now carries one worked example per question type, because
     * the compact column grammar ("Dog=Puppy | Cat=Kitten") is only obvious
     * once you have seen it — and a separate instructions document is a
     * document nobody opens.
     */
    public function downloadTemplate()
    {
        Gate::authorize('create', QuestionBank::class);

        $rows = collect($this->importer->templateSamples());

        return (new FastExcel($rows))->download('question_bulk_upload_template.csv');
    }

    /**
     * Process an uploaded CSV/Excel file.
     *
     * Reading and header-mapping stay here; everything that decides whether a
     * row is a valid question lives in QuestionImportService, which defers to
     * each type's own validateDefinition(). That is what lets the importer
     * support all nine types without knowing anything about them.
     */
    public function storeBulkUpload(Request $request)
    {
        Gate::authorize('create', QuestionBank::class);

        $request->validate([
            'file'    => 'required|file|mimes:csv,txt,xlsx,xls',
            'publish' => 'nullable|boolean',
        ]);

        $school = Auth::user()->school;
        $uploaded = $request->file('file');
        // Drafts by default: a spreadsheet is the one place hundreds of
        // unreviewed questions arrive at once, and until this was a choice they
        // all went straight into every paper picker.
        $publish = $request->boolean('publish');

        try {
            $reader = IOFactory::createReader(ucfirst($uploaded->getClientOriginalExtension()));

            if (strtolower($uploaded->getClientOriginalExtension()) === 'csv'
                && method_exists($reader, 'setDelimiter')) {
                $reader->setDelimiter(',');
            }

            $data = $reader->load($uploaded->getRealPath())
                ->getActiveSheet()
                ->toArray(null, true, true, false);

            if (empty($data) || count($data) <= 1) {
                throw new \RuntimeException('The uploaded file is empty or contains only headers.');
            }

            $headers = $this->mapHeaders(array_shift($data));

            $rows = collect($data)->map(function ($row) use ($headers) {
                $mapped = [];
                foreach ($headers as $index => $header) {
                    $mapped[$header] = isset($row[$index]) ? trim((string) $row[$index]) : null;
                }

                return $mapped;
            });

            $result = $this->importer->import($school, $rows, $publish);
        } catch (ReaderException $e) {
            Log::error('[QuestionImport] unreadable spreadsheet: ' . $e->getMessage());

            return back()->with('error', 'Could not read that file. Please upload a valid CSV or Excel file.');
        } catch (\Throwable $e) {
            Log::error('[QuestionImport] failed: ' . $e->getMessage());

            return back()->with('error', 'The import failed: ' . $e->getMessage());
        }

        if (!empty($result['errors'])) {
            return back()
                ->with('bulk_errors', $result['errors'])
                ->with('success_count', $result['imported'])
                ->with('total_rows', $result['imported'] + $result['skipped'] + count($result['errors']));
        }

        return redirect()
            ->route('school.online-exam.question-bank.index')
            ->with('success', $publish
                ? "Imported and published {$result['imported']} question(s)."
                : "Imported {$result['imported']} question(s) as drafts — publish them when you are ready.");
    }

    /**
     * Normalise the spreadsheet's header row to the keys the import service
     * reads. Tolerates the trailing '*' the template uses to mark required
     * columns, and the legacy A/B/C/D headers from the old template so an
     * existing file a school already has still imports.
     *
     * @param array<int, mixed> $raw
     * @return array<int, string>
     */
    private function mapHeaders(array $raw): array
    {
        $aliases = [
            'correct_answer(a/b/c/d)' => 'answer',
            'correct_answer'          => 'answer',
            'option_a'                => 'option_a',
            'option_b'                => 'option_b',
            'option_c'                => 'option_c',
            'option_d'                => 'option_d',
            'type'                    => 'question_type',
            'level'                   => 'difficulty',
            'chapter'                 => 'topic',
        ];

        $headers = [];

        foreach ($raw as $header) {
            $clean = Str::of((string) $header)->trim()->replace('*', '')->lower()->replace(' ', '_')->toString();
            $headers[] = $aliases[$clean] ?? $clean;
        }

        return $headers;
    }
}
