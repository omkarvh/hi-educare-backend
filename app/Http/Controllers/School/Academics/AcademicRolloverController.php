<?php

namespace App\Http\Controllers\School\Academics;

use App\Http\Controllers\Controller;
use App\Models\AcademicSession;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Services\Academic\AcademicRolloverService;
use App\Services\Academic\AcademicYearService;
use App\Services\Academic\RolloverException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Year-end rollover wizard — the admin face of AcademicRolloverService.
 *
 * Flow: create (map each class → next class / graduate) → preview (dry-run counts)
 * → commit (transactional). The risky enrollment mutation lives entirely in the
 * service; this controller only collects input and renders the preview/result.
 */
class AcademicRolloverController extends Controller
{
    public function create(Request $request, AcademicYearService $years)
    {
        $source = $this->resolveSource($request, $years);
        if (! $source) {
            return redirect()->route('school.academic-sessions.index')
                ->with('error', 'Create and set a current session before running a rollover.');
        }

        return view('school.academics.rollover.create', [
            'source'   => $source,
            'sessions' => AcademicSession::ordered()->get(),
            'targets'  => AcademicSession::where('id', '!=', $source->id)->ordered()->get(),
            'rows'     => $this->sourceRows($source->id),
            'sections' => $this->targetSections(),
        ]);
    }

    public function preview(Request $request)
    {
        $data = $this->validateRequest($request);

        try {
            $rules = $this->buildRules($request);
            $preview = app(AcademicRolloverService::class)->preview(
                auth()->user()->school_id,
                (int) $data['source_session_id'],
                (int) $data['target_session_id'],
                $rules
            );
        } catch (RolloverException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        if (empty($preview['lines'])) {
            return back()->withInput()->with('warning', 'Nothing selected to promote or graduate. Choose an action for at least one class.');
        }

        return view('school.academics.rollover.preview', [
            'source'   => AcademicSession::findOrFail($data['source_session_id']),
            'target'   => AcademicSession::findOrFail($data['target_session_id']),
            'preview'  => $this->labelLines($preview),
            'rawRows'  => (array) $request->input('rows', []),
            'activate' => $request->boolean('activate_target'),
        ]);
    }

    public function commit(Request $request, AcademicRolloverService $rollover)
    {
        $data = $this->validateRequest($request);

        try {
            $rules = $this->buildRules($request);
            $result = $rollover->commit(
                auth()->user()->school_id,
                (int) $data['source_session_id'],
                (int) $data['target_session_id'],
                $rules,
                ['activate_target' => $request->boolean('activate_target')]
            );
        } catch (RolloverException $e) {
            return redirect()->route('school.academic-sessions.rollover.create')
                ->with('error', $e->getMessage());
        }

        $msg = "Rollover complete — <strong>{$result['totals']['promote']}</strong> promoted, "
            . "<strong>{$result['totals']['graduate']}</strong> graduated."
            . ($request->boolean('activate_target') ? ' The target session is now current.' : '');

        return redirect()->route('school.academic-sessions.index')->with('success', $msg);
    }

    // ----------------------------------------------------------------- helpers

    private function resolveSource(Request $request, AcademicYearService $years): ?AcademicSession
    {
        if ($request->filled('source_session_id')) {
            return AcademicSession::find($request->integer('source_session_id'));
        }
        return $years->currentOrNull();
    }

    private function validateRequest(Request $request): array
    {
        return $request->validate([
            'source_session_id' => 'required|integer',
            'target_session_id' => 'required|integer|different:source_session_id',
            'rows'              => 'array',
            'rows.*.action'     => 'nullable|in:promote,graduate,hold',
        ]);
    }

    /** Build the service rules from the submitted form (deriving to_class from to_section). */
    private function buildRules(Request $request): array
    {
        $rules = [];

        foreach ((array) $request->input('rows', []) as $row) {
            $action = $row['action'] ?? 'hold';
            if (! in_array($action, ['promote', 'graduate'], true)) {
                continue; // 'hold' / unset → leave that class untouched
            }

            $rule = [
                'from_class_id'   => (int) ($row['from_class_id'] ?? 0),
                'from_section_id' => (int) ($row['from_section_id'] ?? 0),
                'action'          => $action,
            ];

            if ($action === 'promote') {
                $section = Section::find((int) ($row['to_section_id'] ?? 0)); // tenant-scoped
                if (! $section) {
                    throw new RolloverException('Choose a valid "promote to" section for every class set to Promote.');
                }
                $rule['to_class_id']   = $section->school_class_id;
                $rule['to_section_id'] = $section->id;
            }

            $rules[] = $rule;
        }

        return $rules;
    }

    /** Class+section combos in the source session that have active students. */
    private function sourceRows(int $sourceId): \Illuminate\Support\Collection
    {
        return DB::table('student_session as ss')
            ->join('school_classes as c', 'c.id', '=', 'ss.school_class_id')
            ->join('sections as s', 's.id', '=', 'ss.section_id')
            ->where('ss.academic_session_id', $sourceId)
            ->where('ss.status', 'active')
            ->groupBy('ss.school_class_id', 'ss.section_id', 'c.name', 's.name')
            // Aliased join, so levelOrderSql() is given the alias. MIN() because
            // this is grouped — see docs/class-ordering-consistency-plan.md §4.1.
            ->orderByRaw('MIN(' . SchoolClass::levelOrderSql('c') . ')')
            ->orderBy('c.name')->orderBy('s.name')
            ->select(
                'ss.school_class_id', 'ss.section_id',
                'c.name as class_name', 's.name as section_name',
                DB::raw('COUNT(*) as student_count')
            )
            ->get();
    }

    /** All sections (with class label) for the "promote to" dropdown. */
    private function targetSections(): \Illuminate\Support\Collection
    {
        // Sorting by the "Class — Section" label is a plain string sort, so it
        // inherits every class-ordering defect: Class IX before Class V, and
        // Nursery/KG below Class XII. Rank by the school's own class order
        // instead. See docs/class-ordering-consistency-plan.md.
        $classRank = SchoolClass::orderedByLevel()->pluck('id')->flip();

        return Section::with('schoolClass')->get()
            ->sortBy(fn ($s) => [$classRank[$s->school_class_id] ?? PHP_INT_MAX, $s->name])
            ->map(fn ($s) => [
                'id'    => $s->id,
                'label' => ($s->schoolClass->name ?? '?') . ' — ' . $s->name,
            ])
            ->values();
    }

    /** Enrich preview lines with human-readable class/section labels. */
    private function labelLines(array $preview): array
    {
        $classes = SchoolClass::pluck('name', 'id');
        $sections = Section::pluck('name', 'id');

        $preview['lines'] = array_map(function ($line) use ($classes, $sections) {
            $line['from_label'] = ($classes[$line['from_class_id']] ?? '?') . ' — ' . ($sections[$line['from_section_id']] ?? '?');
            if (($line['action'] ?? null) === 'promote') {
                $line['to_label'] = ($classes[$line['to_class_id']] ?? '?') . ' — ' . ($sections[$line['to_section_id']] ?? '?');
            }
            return $line;
        }, $preview['lines']);

        return $preview;
    }
}
