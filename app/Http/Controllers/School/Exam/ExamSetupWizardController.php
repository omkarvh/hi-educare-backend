<?php

namespace App\Http\Controllers\School\Exam;

use App\Http\Controllers\Controller;
use App\Models\Exam;
use App\Models\ExamMarkDistribution;
use App\Models\ExamType;
use App\Models\Grade;
use App\Models\SchoolClass;
use App\Services\Academic\AcademicYearService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * ExamSetupWizardController — the guided front door onto exam setup.
 *
 * To enter one mark today a school must assemble four layers, three of them
 * empty by default: exam types (components like Theory/Practical), grades, the
 * exam itself, and then — the wall — a mark-distribution row for every
 * (class × subject × component). Eight classes × six subjects × two components
 * is 96 rows typed by hand, per exam. That grid is the module's biggest
 * daily-support cost.
 *
 * This wizard collapses it: pick a marks pattern, pick the classes, name the
 * exam, and it creates the Exam, ensures the pattern's exam types exist, seeds a
 * standard grade scale if none exist yet, and generates the ENTIRE
 * mark-distribution grid in one transaction. Same slide-in drawer + live preview
 * as the Fee Setup wizard, so it feels familiar.
 *
 * It produces exactly what the manual screens produce (ExamController::store,
 * ExamScheduleController::store) — no new data model, no migration.
 */
class ExamSetupWizardController extends Controller
{
    /** Max components a school can define for one subject (sanity ceiling). */
    private const MAX_COMPONENTS = 15;

    /**
     * Quick-fill presets sent to the view. They only PREFILL the component
     * builder — the builder is the source of truth, so a school can start from a
     * preset and then add Notebook / SEA / Periodic-Test rows until the subject's
     * real structure (often 4+ components) is captured.
     */
    private const PRESETS = [
        'simple' => [
            'label'      => 'Single Paper',
            'desc'       => '100 / pass 33',
            'components' => [
                ['name' => 'Written Exam', 'abbr' => 'WE', 'max' => 100, 'pass' => 33],
            ],
        ],
        'theory_practical' => [
            'label'      => 'Theory + Practical',
            'desc'       => '80 + 20',
            'components' => [
                ['name' => 'Theory',    'abbr' => 'TH', 'max' => 80, 'pass' => 27],
                ['name' => 'Practical', 'abbr' => 'PR', 'max' => 20, 'pass' => 7],
            ],
        ],
        'cbse_term' => [
            'label'      => 'CBSE Term (PT + NB + SEA + Exam)',
            'desc'       => '10 + 5 + 5 + 80',
            'components' => [
                ['name' => 'Periodic Test',       'abbr' => 'PT',  'max' => 10, 'pass' => 3],
                ['name' => 'Notebook',            'abbr' => 'NB',  'max' => 5,  'pass' => 0],
                ['name' => 'Subject Enrichment',  'abbr' => 'SEA', 'max' => 5,  'pass' => 0],
                ['name' => 'Term Exam',           'abbr' => 'EX',  'max' => 80, 'pass' => 27],
            ],
        ],
    ];

    /**
     * Standard 8-band grade scale, seeded ONLY when a school has no grades yet.
     * Bands are continuous (each max = next min − 0.01) so every percentage maps.
     */
    private const DEFAULT_GRADES = [
        ['name' => 'A1', 'min' => 90, 'max' => 100],
        ['name' => 'A2', 'min' => 80, 'max' => 89.99],
        ['name' => 'B1', 'min' => 70, 'max' => 79.99],
        ['name' => 'B2', 'min' => 60, 'max' => 69.99],
        ['name' => 'C1', 'min' => 50, 'max' => 59.99],
        ['name' => 'C2', 'min' => 40, 'max' => 49.99],
        ['name' => 'D',  'min' => 33, 'max' => 39.99],
        ['name' => 'E',  'min' => 0,  'max' => 32.99],
    ];

    public function index(Request $request, AcademicYearService $years): View
    {
        $session = $years->currentOrNull();

        $data = [
            'activeTab'     => 'setup-wizard',
            'presets'       => self::PRESETS,
            'classes'       => $this->classOptions(),
            'gradesExist'   => Grade::count() > 0,
            'sessionName'   => $session?->name,
            'defaultStart'  => $session?->start_date ? Carbon::parse($session->start_date)->toDateString() : now()->toDateString(),
        ];

        return $request->ajax()
            ? view('school.exams.setup-wizard._wizard_body', $data)
            : view('school.exams.setup-wizard.index', $data);
    }

    /**
     * AJAX preview — counts exactly what will be created, no writes.
     */
    public function preview(Request $request): JsonResponse
    {
        $data = $this->validatePayload($request, forStore: false);

        $components = $data['components'];
        $breakdown  = $this->breakdown($data['class_ids'], count($components));

        return response()->json([
            'components'      => array_map(fn ($c) => $c['name'] . ' (' . rtrim(rtrim(number_format($c['max'], 2, '.', ''), '0'), '.') . ')', $components),
            'components_total'=> rtrim(rtrim(number_format(array_sum(array_column($components, 'max')), 2, '.', ''), '0'), '.'),
            'breakdown'       => $breakdown['rows'],
            'total_rows'      => $breakdown['total'],
            'total_subjects'  => $breakdown['subjects'],
            'grades_seed'     => Grade::count() === 0 ? count(self::DEFAULT_GRADES) : 0,
        ]);
    }

    public function store(Request $request, AcademicYearService $years)
    {
        $data = $this->validatePayload($request, forStore: true);

        $session = $years->currentOrNull();
        if (! $session) {
            return $this->fail($request, 'No current academic session. Set one before creating an exam.');
        }

        $components = $data['components'];

        try {
            $result = DB::transaction(function () use ($data, $components, $session) {
                // 1. The exam itself.
                $exam = Exam::create([
                    'academic_session_id' => $session->id,
                    'name'                => $data['exam_name'],
                    'start_date'          => $data['start_date'],
                    'end_date'            => $data['end_date'],
                ]);

                // 2. Ensure each component exists as an exam type (reused across exams).
                $typeIds = [];
                foreach ($components as $c) {
                    $typeIds[$c['name']] = ExamType::firstOrCreate(
                        ['name' => $c['name']],
                        ['abbreviation' => $c['abbr'] ?: mb_substr($c['name'], 0, 4)]
                    )->id;
                }

                // 3. Seed a grade scale only if the school has none — never clobber.
                $gradesSeeded = 0;
                if (Grade::count() === 0) {
                    foreach (self::DEFAULT_GRADES as $g) {
                        Grade::create([
                            'name'           => $g['name'],
                            'min_percentage' => $g['min'],
                            'max_percentage' => $g['max'],
                            'description'    => 'Seeded by Exam Setup Wizard.',
                        ]);
                        $gradesSeeded++;
                    }
                }

                // 4. The grid: a distribution per class × subject × component.
                $rows = 0;
                $classes = SchoolClass::with('subjects')->whereIn('id', $data['class_ids'])->orderedByLevel()->get();
                foreach ($classes as $class) {
                    foreach ($class->subjects as $subject) {
                        foreach ($components as $c) {
                            ExamMarkDistribution::updateOrCreate(
                                [
                                    'exam_id'         => $exam->id,
                                    'school_class_id' => $class->id,
                                    'subject_id'      => $subject->id,
                                    'exam_type_id'    => $typeIds[$c['name']],
                                ],
                                ['max_marks' => $c['max'], 'passing_marks' => $c['pass']]
                            );
                            $rows++;
                        }
                    }
                }

                return ['exam' => $exam, 'rows' => $rows, 'grades' => $gradesSeeded];
            });
        } catch (\Throwable $e) {
            return $this->fail($request, 'Could not set up the exam: ' . $e->getMessage());
        }

        $msg = 'Exam "' . $result['exam']->name . '" created with ' . $result['rows']
            . ' mark row(s)' . ($result['grades'] ? ' and ' . $result['grades'] . ' grade band(s)' : '')
            . '. Head to Enter Marks to begin.';

        if ($request->ajax()) {
            return response()->json(['message' => $msg, 'redirect' => route('school.exam-marks.entry')]);
        }

        return redirect()->route('school.exams.index')->with('success', $msg);
    }

    // ------------------------------------------------------------------ helpers

    private function validatePayload(Request $request, bool $forStore): array
    {
        $rules = [
            'class_ids'          => ['required', 'array', 'min:1'],
            'class_ids.*'        => ['integer', 'exists:school_classes,id'],
            'components'         => ['required', 'array', 'min:1', 'max:' . self::MAX_COMPONENTS],
            'components.*.name'  => ['required', 'string', 'max:100'],
            'components.*.abbr'  => ['nullable', 'string', 'max:20'],
            'components.*.max'   => ['required', 'numeric', 'min:1'],
            'components.*.pass'  => ['required', 'numeric', 'min:0'],
        ];

        if ($forStore) {
            $rules['exam_name']  = ['required', 'string', 'max:255'];
            $rules['start_date'] = ['required', 'date'];
            $rules['end_date']   = ['required', 'date', 'after_or_equal:start_date'];
        }

        $data = $request->validate($rules);

        // Normalise numeric fields and enforce per-row + cross-row invariants the
        // array validation rules can't express.
        $seen = [];
        foreach ($data['components'] as $i => $c) {
            $data['components'][$i]['max']  = (float) $c['max'];
            $data['components'][$i]['pass'] = (float) $c['pass'];

            if ($data['components'][$i]['pass'] > $data['components'][$i]['max']) {
                throw ValidationException::withMessages([
                    "components.$i.pass" => "Passing marks for \"{$c['name']}\" cannot exceed its maximum.",
                ]);
            }

            $key = mb_strtolower(trim($c['name']));
            if (isset($seen[$key])) {
                throw ValidationException::withMessages([
                    "components.$i.name" => "Component \"{$c['name']}\" is listed twice — each component needs a unique name.",
                ]);
            }
            $seen[$key] = true;
        }

        // SECURITY: only the authenticated school's classes.
        $ownedCount = SchoolClass::whereIn('id', $data['class_ids'])->count();
        abort_unless($ownedCount === count(array_unique($data['class_ids'])), 403, 'Unauthorized class in request.');

        return $data;
    }

    /**
     * Per-class subject counts and the resulting row total, for the preview.
     *
     * @return array{rows: array<int, array{class: string, subjects: int, rows: int}>, total: int, subjects: int}
     */
    private function breakdown(array $classIds, int $componentCount): array
    {
        $classes = SchoolClass::with('subjects')->whereIn('id', $classIds)->orderedByLevel()->get();

        $rows = [];
        $total = 0;
        $subjects = 0;
        foreach ($classes as $class) {
            $n = $class->subjects->count();
            $subjects += $n;
            $classRows = $n * $componentCount;
            $total += $classRows;
            $rows[] = ['class' => $class->name, 'subjects' => $n, 'rows' => $classRows];
        }

        return ['rows' => $rows, 'total' => $total, 'subjects' => $subjects];
    }

    /** Classes with their subject counts, for the class-picker step. */
    private function classOptions()
    {
        return SchoolClass::withCount('subjects')->orderedByLevel()->get()
            ->map(fn ($c) => ['id' => $c->id, 'name' => $c->name, 'subjects' => $c->subjects_count]);
    }

    private function fail(Request $request, string $message)
    {
        if ($request->ajax()) {
            return response()->json(['message' => $message], 422);
        }

        return redirect()->back()->withInput()->with('error', $message);
    }
}
