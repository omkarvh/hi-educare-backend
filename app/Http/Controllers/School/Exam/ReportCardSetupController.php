<?php

namespace App\Http\Controllers\School\Exam;

use App\Http\Controllers\Controller;
use App\Models\Certificate;
use App\Models\Exam;
use App\Models\ExamMarkDistribution;
use App\Models\Grade;
use App\Models\MarksheetPreset;
use App\Models\ReportCardSetup;
use App\Models\SchoolClass;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
// Import the Job
use App\Jobs\SendExamResultNotifications;

class ReportCardSetupController extends Controller
{
    public function index()
    {
        $setups = ReportCardSetup::with('template', 'exams')->get();
        return view('school.exams.report-card-setup.index', compact('setups'));
    }

    public function create()
    {
        $templates = Certificate::where('name', 'LIKE', '%report%')
            ->orWhere('name', 'LIKE', '%marksheet%')
            ->orWhere('name', 'LIKE', '%template%')
            ->get();
        $exams     = Exam::with('academicSession')
            ->forSession(\App\Support\AcademicContext::effectiveId())
            ->get();
        $presets   = MarksheetPreset::availableFor(Auth::user()->school_id)->get();
        return view('school.exams.report-card-setup.create', compact('templates', 'exams', 'presets'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name'               => 'required|string|max:255',
            // Enforced server-side too: the create form's <select required> is a
            // no-op when the school has no templates yet, and a setup saved with
            // a null template_id breaks this list page for good.
            'template_id'        => 'required|exists:certificates,id',
            'exams'              => 'required|array|min:1',
            'exams.*.id'         => 'required|exists:exams,id',
            'exams.*.weightage'  => 'required|numeric|min:0.01|max:100',
            'orientation'        => 'nullable|string|in:portrait,landscape',
        ], [
            'template_id.required' => 'Please choose a Report Card Template. If the list is empty, create one under Certificates first.',
            'template_id.exists'   => 'That report card template no longer exists. Please choose another.',
            'exams.required' => 'Please add at least one exam to the report card before saving.',
            'exams.min'      => 'Please add at least one exam to the report card before saving.',
        ]);

        $setup = ReportCardSetup::create($request->only('name', 'template_id', 'orientation'));

        $examsToSync = collect($validated['exams'])->mapWithKeys(function ($exam) {
            return [$exam['id'] => ['weightage' => $exam['weightage']]];
        });

        $setup->exams()->sync($examsToSync);

        return redirect()->route('school.report-card-setups.index')->with('success', 'Report Card Setup created successfully.');
    }

    public function edit(ReportCardSetup $reportCardSetup)
    {
        $templates = Certificate::where('name', 'LIKE', '%report%')
            ->orWhere('name', 'LIKE', '%marksheet%')
            ->orWhere('name', 'LIKE', '%template%')
            ->get();
        $reportCardSetup->load('exams');
        // Effective-session exams, plus any exams already attached to this
        // setup (so old cross-session setups stay editable).
        $sessionId   = \App\Support\AcademicContext::effectiveId();
        $attachedIds = $reportCardSetup->exams->pluck('id');
        $exams     = Exam::with('academicSession')
            ->when($sessionId, fn ($q) => $q->where(fn ($w) => $w
                ->where('academic_session_id', $sessionId)
                ->orWhereIn('id', $attachedIds)))
            ->get();
        $presets   = MarksheetPreset::availableFor(Auth::user()->school_id)->get();
        return view('school.exams.report-card-setup.edit', compact('reportCardSetup', 'templates', 'exams', 'presets'));
    }

    public function update(Request $request, ReportCardSetup $reportCardSetup): RedirectResponse
    {
        $validated = $request->validate([
            'name'              => 'required|string|max:255',
            'template_id'       => 'required|exists:certificates,id',
            'exams'             => 'nullable|array',
            'exams.*.id'        => 'required|exists:exams,id',
            'exams.*.weightage' => 'required|numeric|min:0.01|max:100',
            'orientation'       => 'nullable|string|in:portrait,landscape',
        ], [
            'template_id.required' => 'Please choose a Report Card Template. If the list is empty, create one under Certificates first.',
            'template_id.exists'   => 'That report card template no longer exists. Please choose another.',
        ]);

        $reportCardSetup->update($request->only('name', 'template_id', 'orientation'));

        $examsToSync = collect($validated['exams'] ?? [])->mapWithKeys(function ($exam) {
            return [$exam['id'] => ['weightage' => $exam['weightage']]];
        });

        $reportCardSetup->exams()->sync($examsToSync);

        return redirect()->route('school.report-card-setups.index')->with('success', 'Report Card Setup updated successfully.');
    }

    public function destroy(ReportCardSetup $reportCardSetup): RedirectResponse
    {
        // Detach all linked exams before deleting
        $reportCardSetup->exams()->detach();
        $reportCardSetup->delete();
        return redirect()->route('school.report-card-setups.index')->with('success', 'Report Card Setup deleted successfully.');
    }

    /**
     * Publish the report card: freeze the result snapshot, then notify parents.
     * Notifications fire only on a genuine unpublished → published transition
     * (idempotent — re-publishing does not re-spam).
     */
    public function publish(ReportCardSetup $reportCardSetup, \App\Services\ResultComputationService $results): RedirectResponse
    {
        $wasPublished = (bool) $reportCardSetup->is_published;

        $reportCardSetup->update(['is_published' => true]);

        // Freeze an immutable result-of-record snapshot for each component exam
        // (powers analytics, the public portal, and revised-result tracking).
        $reportCardSetup->loadMissing('exams');
        foreach ($reportCardSetup->exams as $exam) {
            try {
                $results->compute($exam, publish: true);
            } catch (\Throwable $e) {
                \Log::warning('Result snapshot computation failed for exam ' . $exam->id . ': ' . $e->getMessage());
            }
        }

        if (!$wasPublished) {
            SendExamResultNotifications::dispatch($reportCardSetup);
            return redirect()->back()->with('success', 'Report Card published. Result snapshot frozen and notifications are being sent to parents.');
        }

        return redirect()->back()->with('success', 'Report Card re-published and result snapshot refreshed. (Parents were already notified.)');
    }

    public function unpublish(ReportCardSetup $reportCardSetup): RedirectResponse
    {
        $reportCardSetup->update(['is_published' => false]);
        return redirect()->back()->with('success', 'Report Card has been unpublished.');
    }

    // ────────────────────────────────────────────────────────────────────────
    // DESIGNER API
    // ────────────────────────────────────────────────────────────────────────

    /**
     * GET /school/report-card-setups/{id}/designer-data
     *
     * Returns all context data needed by the Alpine.js designer:
     *   - The exams linked to this setup with their mark components + max marks
     *   - All subjects for the class(es) associated with those exams
     *   - The existing column_config (so the designer can reload it)
     *   - Available presets for the school
     *
     * The designer calls this on mount so it can render a LIVE, accurate
     * preview table using real subject names and real exam components.
     */
    public function designerData(ReportCardSetup $reportCardSetup): JsonResponse
    {
        $reportCardSetup->load('exams.academicSession');
        $schoolId = Auth::user()->school_id;

        // ── 1. Build exam data with their mark components per class ──────────
        $examData = [];
        $allClassIds = collect();

        foreach ($reportCardSetup->exams as $exam) {
            // Get all distributions for this exam, grouped by class then by component
            $distributions = ExamMarkDistribution::where('exam_id', $exam->id)
                ->where('school_id', $schoolId)
                ->with('examType')
                ->get();

            $allClassIds = $allClassIds->merge($distributions->pluck('school_class_id'));

            // Build unique component list for this exam (ordered by first occurrence)
            $components = [];
            $seenTypes  = [];
            foreach ($distributions as $dist) {
                if ($dist->examType && !isset($seenTypes[$dist->examType->id])) {
                    $seenTypes[$dist->examType->id] = true;
                    $components[] = [
                        'exam_type_id'   => $dist->examType->id,
                        'name'           => $dist->examType->name,
                        'abbreviation'   => $dist->examType->abbreviation,
                        'max_marks'      => $dist->max_marks,
                    ];
                }
            }

            $examData[] = [
                'id'         => $exam->id,
                'name'       => $exam->name,
                'weightage'  => (float) $exam->pivot->weightage,
                'components' => $components,
            ];
        }

        // ── 2. Get subjects for all classes linked to these exams ────────────
        $classIds  = $allClassIds->unique()->values();
        $subjects  = [];
        $seenSubjectIds = [];

        if ($classIds->isNotEmpty()) {
            $classes = SchoolClass::with('subjects')
                ->whereIn('id', $classIds)
                ->where('school_id', $schoolId)
                ->orderedByLevel()->get();

            foreach ($classes as $class) {
                foreach ($class->subjects as $subject) {
                    if (!isset($seenSubjectIds[$subject->id])) {
                        $seenSubjectIds[$subject->id] = true;
                        $subjects[] = [
                            'id'   => $subject->id,
                            'name' => $subject->name,
                            'code' => $subject->code ?? '',
                        ];
                    }
                }
            }
        }

        // ── 3. Get grading scale for preview ────────────────────────────────
        $grades = Grade::where('school_id', $schoolId)
            ->orderBy('min_percentage')
            ->get(['name', 'min_percentage', 'max_percentage']);

        // ── 4. Available presets ─────────────────────────────────────────────
        $presets = MarksheetPreset::availableFor($schoolId)
            ->get(['id', 'name', 'description', 'column_config', 'style_config', 'section_config']);

        return response()->json([
            'setup_id'             => $reportCardSetup->id,
            'setup_name'           => $reportCardSetup->name,
            'exams'                => $examData,
            'subjects'             => $subjects,
            'grades'               => $grades,
            'current_column_config' => $reportCardSetup->column_config ?? [],
            'current_style_config' => $reportCardSetup->style_config ?? $this->defaultStyleConfig(),
            'current_section_config' => $reportCardSetup->section_config ?? $this->defaultSectionConfig(),
            'presets'              => $presets,
            'orientation'          => $reportCardSetup->orientation ?? 'portrait',
        ]);
    }

    /**
     * POST /school/report-card-setups/{id}/column-config
     *
     * Saves the column_config, style_config, and section_config
     * produced by the Alpine.js designer back to the setup.
     */
    public function saveColumnConfig(Request $request, ReportCardSetup $reportCardSetup): JsonResponse
    {
        $validated = $request->validate([
            'column_config'            => 'required|array|min:1',
            'column_config.*.type'     => 'required|string',
            'column_config.*.label'    => 'required|string|max:100',
            'column_config.*.visible'  => 'required|boolean',
            'column_config.*.exam_index'     => 'nullable|integer',
            'column_config.*.component_name' => 'nullable|string|max:100',
            'column_config.*.show_subtotal'  => 'nullable|boolean',
            'column_config.*.locked'         => 'nullable|boolean',
            'style_config'             => 'nullable|array',
            'section_config'           => 'nullable|array',
            'orientation'              => 'nullable|string|in:portrait,landscape',
        ]);

        $reportCardSetup->update([
            'column_config'  => $validated['column_config'],
            'style_config'   => $validated['style_config'] ?? $this->defaultStyleConfig(),
            'section_config' => $validated['section_config'] ?? $this->defaultSectionConfig(),
            'orientation'    => $validated['orientation'] ?? 'portrait',
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Column configuration saved successfully.',
        ]);
    }

    // ────────────────────────────────────────────────────────────────────────
    // PRIVATE HELPERS
    // ────────────────────────────────────────────────────────────────────────

    private function defaultStyleConfig(): array
    {
        return [
            'header_bg'    => '#1a5c1a',
            'header_color' => '#ffffff',
            'border_color' => '#999999',
            'font_size'    => '12px',
            'row_alt_bg'   => '#f9f9f9',
        ];
    }

    private function defaultSectionConfig(): array
    {
        return [
            'show_school_header'  => true,
            'show_student_info'   => true,
            'show_attendance'     => true,
            'show_cocurricular'   => true,
            'show_grading_scale'  => true,
            'show_signatures'     => true,
            'show_photo'          => true,
            'show_qr_code'        => false,
            'marks_decimal'       => 'round', // 'round', 'decimal_1', 'decimal_2'
        ];
    }
}
