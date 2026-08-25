<?php

namespace App\Http\Controllers\School\Lead;

use App\Http\Controllers\Controller;
use App\Models\AdmissionEnquiry;
use App\Models\Lead\LeadActivity;
use App\Models\Lead\LeadPipelineStage;
use App\Models\Lead\LeadSource;
use App\Models\SchoolClass;
use App\Models\Staff;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/**
 * Lead detail = the unified activity timeline + stage/source/owner summary.
 * (Editing the underlying enquiry fields still happens via the existing
 * front-office enquiry CRUD; this surface is the CRM view of the same record.)
 */
class LeadController extends Controller
{
    use \App\Http\Controllers\Concerns\CapturesLeads;

    /**
     * The searchable / filterable / sortable lead table — the power-view
     * companion to the Kanban board. Filters are plain query-string GET so the
     * URL is shareable and export can reuse the exact same builder later.
     */
    public function index(Request $request)
    {
        $leads = $this->filteredLeadsQuery($request)->paginate(20)->withQueryString();

        return view('school.lead.index', [
            'leads' => $leads,
            'stages' => LeadPipelineStage::where('is_active', true)->orderBy('sort_order')->get(),
            'sources' => LeadSource::where('is_active', true)->orderBy('sort_order')->orderBy('name')->get(),
            'staff' => Staff::with('user')->get(),
            'classes' => SchoolClass::orderedByLevel()->get(),
            'filters' => $request->only(['q', 'stage_id', 'source_id', 'assigned_to', 'school_class_id', 'converted', 'ready', 'sort', 'dir']),
        ]);
    }

    /**
     * The filtered + sorted lead builder shared by the list view and export,
     * so both always agree on what "these leads" means.
     */
    private function filteredLeadsQuery(Request $request)
    {
        $query = AdmissionEnquiry::query()
            ->with(['leadSource', 'pipelineStage', 'assignedStaff.user', 'schoolClass', 'application'])
            ->withCount('openTasks');

        if ($request->filled('q')) {
            $term = trim($request->input('q'));
            $query->where(function ($w) use ($term) {
                $w->where('student_name', 'like', "%{$term}%")
                    ->orWhere('parent_name', 'like', "%{$term}%")
                    ->orWhere('phone', 'like', "%{$term}%")
                    ->orWhere('email', 'like', "%{$term}%")
                    ->orWhere('application_no', 'like', "%{$term}%");
            });
        }
        if ($request->filled('stage_id')) {
            $query->where('pipeline_stage_id', $request->input('stage_id'));
        }
        if ($request->filled('source_id')) {
            $query->where('admission_source_id', $request->input('source_id'));
        }
        if ($request->filled('assigned_to')) {
            $request->input('assigned_to') === 'unassigned'
                ? $query->whereNull('assigned_to')
                : $query->where('assigned_to', $request->input('assigned_to'));
        }
        if ($request->filled('school_class_id')) {
            $query->where('school_class_id', $request->input('school_class_id'));
        }
        // "Ready to admit" — the cached readiness on the application. A lead with
        // no application row is never ready, so the negative case has to include
        // the leads that have none at all.
        if ($request->filled('ready')) {
            $request->input('ready') === 'yes'
                ? $query->whereHas('application', fn ($q) => $q->where('completeness_pct', 100))
                : $query->where(fn ($q) => $q->whereDoesntHave('application')
                    ->orWhereHas('application', fn ($qq) => $qq->where('completeness_pct', '<', 100)));
        }
        if ($request->filled('converted')) {
            $request->input('converted') === 'yes'
                ? $query->whereNotNull('converted_student_id')
                : $query->whereNull('converted_student_id');
        }

        $sortable = ['created_at', 'enquiry_date', 'student_name', 'follow_up_date'];
        $sort = in_array($request->input('sort'), $sortable, true) ? $request->input('sort') : 'created_at';
        $dir = $request->input('dir') === 'asc' ? 'asc' : 'desc';

        return $query->orderBy($sort, $dir);
    }

    /** Stream the currently-filtered leads as a CSV. */
    public function export(Request $request)
    {
        $leads = $this->filteredLeadsQuery($request)->get();

        $filename = 'leads_export_' . date('Y_m_d_His') . '.csv';
        $headers = [
            'Content-type' => 'text/csv',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
            'Pragma' => 'no-cache',
            'Cache-Control' => 'must-revalidate, post-check=0, pre-check=0',
            'Expires' => '0',
        ];

        $columns = ['Name', 'Class', 'Parent', 'Phone', 'Email', 'Source', 'Stage', 'Owner', 'Status', 'Application No', 'Enquiry Date', 'Next Follow-up', 'Notes'];

        $callback = function () use ($leads, $columns) {
            $file = fopen('php://output', 'w');
            fputcsv($file, $columns);

            foreach ($leads as $lead) {
                fputcsv($file, [
                    $lead->student_name,
                    optional($lead->schoolClass)->name ?? $lead->class_name,
                    $lead->parent_name,
                    $lead->phone,
                    $lead->email,
                    optional($lead->leadSource)->name ?? $lead->source,
                    optional($lead->pipelineStage)->name,
                    optional(optional($lead->assignedStaff)->user)->name,
                    $lead->converted_student_id ? 'Converted' : 'Open',
                    $lead->application_no,
                    optional($lead->enquiry_date)->format('Y-m-d'),
                    optional($lead->follow_up_date)->format('Y-m-d'),
                    $lead->notes,
                ]);
            }

            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    /** The CSV import screen. */
    public function importForm()
    {
        return view('school.lead.import');
    }

    /** Download a ready-to-fill CSV template. */
    public function importTemplate()
    {
        $headers = [
            'Content-type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="leads_import_template.csv"',
            'Pragma' => 'no-cache',
            'Cache-Control' => 'must-revalidate, post-check=0, pre-check=0',
            'Expires' => '0',
        ];

        $columns = ['Student Name*', 'Class', 'Parent Name', 'Phone', 'Email', 'Source', 'Next Follow-up (YYYY-MM-DD)', 'Notes'];

        $callback = function () use ($columns) {
            $file = fopen('php://output', 'w');
            fputcsv($file, $columns);
            fputcsv($file, ['Aarav Sharma', 'Nursery', 'Rahul Sharma', '9876543210', 'rahul@example.com', 'Walk-in', '', 'Visited campus']);
            fputcsv($file, ['Diya Patel', 'Class 1', 'Nisha Patel', '9812345678', '', 'Referral', '', '']);
            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    /**
     * Import leads from a CSV. Class + source names are matched (case-insensitive)
     * to the school's configured records; unmatched names are kept as snapshots.
     * All-or-nothing: any data error rolls the whole file back.
     */
    public function import(Request $request): RedirectResponse
    {
        $request->validate(['csv_file' => 'required|file|mimes:csv,txt|max:5120']);

        $schoolId = auth()->user()->school_id;
        $handle = fopen($request->file('csv_file')->getRealPath(), 'r');
        $header = fgetcsv($handle);
        if (!$header) {
            return back()->with('error', 'The uploaded file is empty or invalid.');
        }

        // Map headers (case-insensitive, ignore the * and parenthetical hints).
        $map = [];
        foreach ($header as $i => $col) {
            $key = strtolower(trim(preg_replace('/\(.*?\)|\*/', '', $col)));
            $map[$key] = $i;
        }
        if (!isset($map['student name'])) {
            return back()->with('error', 'CSV is missing the required "Student Name" column.');
        }

        // Pre-index classes + sources by lowercased name for fast matching.
        $classes = SchoolClass::get()->keyBy(fn ($c) => strtolower(trim($c->name)));
        $sources = LeadSource::get()->keyBy(fn ($s) => strtolower(trim($s->name)));
        $entryStageId = $this->entryStageId($schoolId);
        $sessionId = optional(app(\App\Services\Academic\AcademicYearService::class)->currentOrNull())->id;

        $get = fn ($row, $key) => isset($map[$key], $row[$map[$key]]) ? trim($row[$map[$key]]) : null;

        $rowNumber = 1;
        $imported = 0;
        $errors = [];

        DB::beginTransaction();
        try {
            while (($row = fgetcsv($handle, 2000, ',')) !== false) {
                $rowNumber++;
                if (empty(array_filter($row))) {
                    continue;
                }

                $name = $get($row, 'student name');
                if (empty($name)) {
                    $errors[] = "Row {$rowNumber}: Student Name is required.";
                    continue;
                }

                $className = $get($row, 'class');
                $sourceName = $get($row, 'source');
                $followUp = $get($row, 'next follow-up');

                if ($followUp && !strtotime($followUp)) {
                    $errors[] = "Row {$rowNumber}: '{$followUp}' is not a valid date (use YYYY-MM-DD).";
                    continue;
                }

                $class = $className ? $classes->get(strtolower($className)) : null;
                $source = $sourceName ? $sources->get(strtolower($sourceName)) : null;

                $enquiry = new AdmissionEnquiry([
                    'student_name' => $name,
                    'class_name' => $class->name ?? $className,
                    'parent_name' => $get($row, 'parent name'),
                    'phone' => $get($row, 'phone'),
                    'email' => $get($row, 'email'),
                    'source' => $source->name ?? $sourceName,
                    'notes' => $get($row, 'notes'),
                    'follow_up_date' => $followUp ?: null,
                ]);
                $enquiry->school_class_id = optional($class)->id;
                $enquiry->admission_source_id = optional($source)->id;
                $enquiry->pipeline_stage_id = $entryStageId;
                $enquiry->academic_session_id = $sessionId;
                $enquiry->enquiry_date = now()->toDateString();
                $enquiry->status = 'Pending';
                $enquiry->save();

                $imported++;
            }

            if (!empty($errors)) {
                DB::rollBack();
                fclose($handle);
                return back()->with('import_errors', $errors)
                    ->with('error', 'Import cancelled — fix the rows below and re-upload. No leads were imported.');
            }

            DB::commit();
            fclose($handle);
        } catch (\Throwable $e) {
            DB::rollBack();
            \Illuminate\Support\Facades\Log::error('Lead import failed: ' . $e->getMessage());
            return back()->with('error', 'An unexpected error occurred during import.');
        }

        return redirect()->route('school.leads.index')->with('success', "Imported {$imported} lead(s).");
    }

    /**
     * Bulk assign / move-stage / delete the selected leads.
     */
    public function bulk(Request $request): RedirectResponse
    {
        $schoolId = auth()->user()->school_id;

        // Empty <select> values arrive as "" — normalise to null so `nullable` applies
        // (an unassign, or "no stage chosen").
        $request->merge([
            'assigned_to' => $request->input('assigned_to') ?: null,
            'stage_id' => $request->input('stage_id') ?: null,
        ]);

        $data = $request->validate([
            'action' => ['required', 'in:assign,stage,delete'],
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer'],
            'assigned_to' => ['nullable', Rule::exists('staff', 'id')->where('school_id', $schoolId)],
            'stage_id' => ['nullable', Rule::exists('lead_pipeline_stages', 'id')->where('school_id', $schoolId)],
        ]);

        // Scope to this school's leads only.
        $leads = AdmissionEnquiry::whereIn('id', $data['ids'])->get();
        if ($leads->isEmpty()) {
            return back()->with('error', 'No matching leads selected.');
        }

        $count = 0;

        if ($data['action'] === 'assign') {
            $newId = $data['assigned_to'] ?? null;
            $name = $newId ? (optional(optional(Staff::with('user')->find($newId))->user)->name ?? 'Staff #' . $newId) : 'Unassigned';
            foreach ($leads as $lead) {
                $lead->assigned_to = $newId;
                $lead->save();
                $this->logSystem($lead, "Bulk assigned to {$name}");
                $count++;
            }
            return back()->with('success', "{$count} lead(s) assigned to {$name}.");
        }

        if ($data['action'] === 'stage') {
            $stage = $data['stage_id'] ? LeadPipelineStage::find($data['stage_id']) : null;
            if (!$stage) {
                return back()->with('error', 'Pick a stage to move the leads to.');
            }
            foreach ($leads as $lead) {
                if ($lead->pipeline_stage_id === $stage->id) {
                    continue;
                }
                $lead->pipeline_stage_id = $stage->id;
                $lead->save();
                $this->logSystem($lead, "Bulk moved to {$stage->name}");
                $count++;
            }
            return back()->with('success', "{$count} lead(s) moved to {$stage->name}.");
        }

        // delete — never remove a lead already converted to a student.
        $skipped = 0;
        foreach ($leads as $lead) {
            if ($lead->converted_student_id) {
                $skipped++;
                continue;
            }
            $lead->delete();
            $count++;
        }
        $msg = "{$count} lead(s) deleted.";
        if ($skipped) {
            $msg .= " {$skipped} skipped (already converted to students).";
        }
        return back()->with('success', $msg);
    }

    /** Small helper to drop a system entry on the timeline. */
    private function logSystem(AdmissionEnquiry $lead, string $subject): void
    {
        LeadActivity::create([
            'admission_enquiry_id' => $lead->id,
            'user_id' => auth()->id(),
            'type' => LeadActivity::TYPE_SYSTEM,
            'subject' => $subject,
            'completed_at' => now(),
        ]);
    }

    /**
     * In-module quick-create — logs a lead WITHOUT leaving Lead Management,
     * writing the structured columns (source/class/stage/session) directly.
     */
    public function store(Request $request): RedirectResponse
    {
        $schoolId = auth()->user()->school_id;

        $validated = $request->validate([
            'student_name' => 'required|string|max:255',
            'class_name' => 'required_without:school_class_id|nullable|string|max:255',
            'school_class_id' => ['nullable', Rule::exists('school_classes', 'id')->where('school_id', $schoolId)],
            'parent_name' => 'required|string|max:255',
            'phone' => 'required|string|max:20',
            'email' => 'nullable|email|max:255',
            'admission_source_id' => ['nullable', Rule::exists('lead_sources', 'id')->where('school_id', $schoolId)],
            'follow_up_date' => 'nullable|date',
            'assigned_to' => 'nullable|exists:staff,id',
            'notes' => 'nullable|string',
        ]);

        $enquiry = new AdmissionEnquiry($validated);
        $enquiry->enquiry_date = now()->toDateString();
        $enquiry->status = 'Pending';
        $this->applyStructuredLeadFields($enquiry, $request);
        $this->seedNewLeadFunnelFields($enquiry, $schoolId);
        $enquiry->save();

        return redirect()->route('school.leads.show', $enquiry->id)->with('success', 'Lead created.');
    }

    /**
     * Follow-up inbox — open tasks (activities with a due date, not yet done)
     * bucketed into Overdue / Due today / Upcoming. `?mine=1` narrows to leads
     * the current user owns.
     */
    public function tasks(Request $request)
    {
        $mine = $request->boolean('mine');
        $myStaffId = Staff::where('user_id', auth()->id())->value('id');

        $query = LeadActivity::with(['enquiry.assignedStaff.user', 'enquiry.pipelineStage', 'user'])
            ->whereNotNull('due_at')->whereNull('completed_at')
            ->whereHas('enquiry', fn ($q) => $q->whereNull('converted_student_id'));

        if ($mine && $myStaffId) {
            $query->whereHas('enquiry', fn ($q) => $q->where('assigned_to', $myStaffId));
        }

        $tasks = $query->orderBy('due_at')->get();

        $startToday = now()->startOfDay();
        $endToday = now()->endOfDay();

        return view('school.lead.tasks', [
            'overdue'  => $tasks->filter(fn ($t) => $t->due_at->lt($startToday))->values(),
            'dueToday' => $tasks->filter(fn ($t) => $t->due_at->between($startToday, $endToday))->values(),
            'upcoming' => $tasks->filter(fn ($t) => $t->due_at->gt($endToday))->values(),
            'mine'     => $mine,
            'canFilterMine' => (bool) $myStaffId,
        ]);
    }

    public function show(
        AdmissionEnquiry $lead,
        \App\Services\Lead\LeadConversionPlanner $planner,
        \App\Services\Lead\LeadDuplicateFinder $duplicates,
    ) {
        $lead->load([
            'leadSource', 'pipelineStage', 'assignedStaff.user', 'schoolClass',
            'academicSession', 'convertedStudent',
            'activities.user',
            'documents.reviewer', 'documents.requirement',
            'entranceTest', 'application',
        ]);

        // Checklist for this lead's class (+ the ones with no class scope).
        $requirements = \App\Models\Lead\LeadDocumentRequirement::where('is_active', true)
            ->where(function ($q) use ($lead) {
                $q->whereNull('school_class_id');
                if ($lead->school_class_id) {
                    $q->orWhere('school_class_id', $lead->school_class_id);
                }
            })
            ->orderBy('sort_order')->get();

        $staff = Staff::with('user')->get();

        // Named so the Convert CTA can say where the lead will land — schools
        // rename "Enrolled", and the kind is what conversion actually keys off.
        $wonStage = LeadPipelineStage::where('kind', LeadPipelineStage::KIND_WON)
            ->orderBy('sort_order')->first();

        // The application, rendered from the catalogue. Readiness is what decides
        // whether this lead can be admitted in one click or needs the full form.
        $appSections = \App\Support\Lead\ApplicationSchema::sections();
        $appValues = \App\Support\Lead\ApplicationMapper::effective($lead);
        $readiness = \App\Support\Lead\ApplicationMapper::readiness($lead);

        // Only worth planning a conversion that could actually happen.
        $conversion = (!$lead->isConverted() && auth()->user()->can('lead.convert'))
            ? $planner->for(auth()->user()->school, $lead)
            : null;

        return view('school.lead.show', [
            'lead' => $lead,
            'requirements' => $requirements,
            'staff' => $staff,
            'wonStage' => $wonStage,
            'appSections' => $appSections,
            'appValues' => $appValues,
            'readiness' => $readiness,
            'conversion' => $conversion,
            'admissionPayload' => \App\Support\Lead\ApplicationMapper::toAdmissionPayload($lead),
            // Other records that look like the same family. Surfaced, never merged.
            'duplicates' => $lead->isConverted() ? ['leads' => collect(), 'students' => collect()] : $duplicates->for($lead),
        ]);
    }

    /** Assign / reassign the owning counsellor (or clear it) inline. */
    public function assign(Request $request, AdmissionEnquiry $lead): RedirectResponse
    {
        $data = $request->validate([
            'assigned_to' => ['nullable', Rule::exists('staff', 'id')->where('school_id', auth()->user()->school_id)],
        ]);

        $newId = $data['assigned_to'] ?? null;
        if ((int) $lead->assigned_to === (int) $newId) {
            return back();
        }

        $old = optional(optional($lead->assignedStaff)->user)->name ?? 'Unassigned';
        $lead->assigned_to = $newId;
        $lead->save();

        $new = $newId
            ? (optional(optional(Staff::with('user')->find($newId))->user)->name ?? 'Staff #' . $newId)
            : 'Unassigned';

        LeadActivity::create([
            'admission_enquiry_id' => $lead->id,
            'user_id' => auth()->id(),
            'type' => LeadActivity::TYPE_SYSTEM,
            'subject' => "Owner changed: {$old} → {$new}",
            'meta' => ['from' => $old, 'to' => $new, 'assigned_to' => $newId],
            'completed_at' => now(),
        ]);

        return back()->with('success', "Lead assigned to {$new}.");
    }

    /** Log a counselling / interview session with a structured recommendation. */
    public function storeCounselling(Request $request, AdmissionEnquiry $lead): RedirectResponse
    {
        $data = $request->validate([
            'scheduled_at' => ['nullable', 'date'],
            'mode' => ['required', 'in:in_person,online,phone'],
            'recommendation' => ['required', 'in:recommend,hold,reject'],
            'body' => ['nullable', 'string', 'max:5000'],
        ]);

        $recLabels = ['recommend' => 'Recommended', 'hold' => 'On hold', 'reject' => 'Not recommended'];

        LeadActivity::create([
            'admission_enquiry_id' => $lead->id,
            'user_id' => auth()->id(),
            'type' => LeadActivity::TYPE_COUNSELLING,
            'subject' => 'Counselling / interview — ' . $recLabels[$data['recommendation']],
            'body' => $data['body'] ?? null,
            'outcome' => $recLabels[$data['recommendation']],
            'completed_at' => now(),
            'meta' => [
                'mode' => $data['mode'],
                'recommendation' => $data['recommendation'],
                'scheduled_at' => $data['scheduled_at'] ?? null,
            ],
        ]);

        return back()->with('success', 'Counselling session recorded.');
    }

    /** Log a manual activity (note / call / whatsapp / visit / follow-up task). */
    public function storeActivity(Request $request, AdmissionEnquiry $lead): RedirectResponse
    {
        $data = $request->validate([
            'type' => ['required', 'string', 'in:' . implode(',', LeadActivity::MANUAL_TYPES)],
            'direction' => ['nullable', 'in:in,out'],
            'subject' => ['nullable', 'string', 'max:255'],
            'body' => ['nullable', 'string', 'max:5000'],
            'outcome' => ['nullable', 'string', 'max:255'],
            'due_at' => ['nullable', 'date'],
        ]);

        LeadActivity::create([
            'admission_enquiry_id' => $lead->id,
            'user_id' => auth()->id(),
            'type' => $data['type'],
            'direction' => $data['direction'] ?? null,
            'subject' => $data['subject'] ?? null,
            'body' => $data['body'] ?? null,
            'outcome' => $data['outcome'] ?? null,
            'due_at' => $data['due_at'] ?? null,
            // A non-task interaction is complete the moment it's logged.
            'completed_at' => empty($data['due_at']) ? now() : null,
        ]);

        // Keep the enquiry's next follow-up date in sync when a task is scheduled.
        if (!empty($data['due_at'])) {
            $lead->follow_up_date = $data['due_at'];
            $lead->save();
        }

        return back()->with('success', 'Activity logged.');
    }

    /** Mark an open follow-up task complete. */
    public function completeTask(AdmissionEnquiry $lead, LeadActivity $activity): RedirectResponse
    {
        abort_unless($activity->admission_enquiry_id === $lead->id, 404);

        $activity->completed_at = now();
        $activity->save();

        return back()->with('success', 'Task marked complete.');
    }
}
