<?php

namespace App\Http\Controllers\School\Lead;

use App\Http\Controllers\Controller;
use App\Models\AdmissionEnquiry;
use App\Models\Lead\LeadActivity;
use App\Models\Lead\LeadPipelineStage;
use App\Models\Lead\LeadSource;
use App\Models\SchoolClass;
use App\Models\Staff;
use App\Services\Lead\LeadDefaults;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * The Kanban pipeline board — columns are configurable stages, cards are leads.
 * Dragging a card writes a `stage_change` activity to the timeline.
 */
class LeadBoardController extends Controller
{
    public function index()
    {
        $schoolId = (int) auth()->user()->school_id;

        $stages = $this->stagesForSchool($schoolId);
        $entryStageId = optional(
            $stages->firstWhere('kind', LeadPipelineStage::KIND_LEAD) ?? $stages->first()
        )->id;

        $enquiries = AdmissionEnquiry::with(['leadSource', 'assignedStaff.user', 'schoolClass'])
            ->withCount('openTasks')
            ->orderByDesc('enquiry_date')
            ->get();

        // Leads with no explicit stage bucket into the entry column.
        $byStage = $enquiries->groupBy(fn ($e) => $e->pipeline_stage_id ?? $entryStageId);

        // Quick-create modal data.
        $sources = LeadSource::where('is_active', true)->orderBy('sort_order')->orderBy('name')->get();
        $classes = SchoolClass::orderedByLevel()->get();
        $staff = Staff::with('user')->get();

        return view('school.lead.board', compact('stages', 'byStage', 'entryStageId', 'sources', 'classes', 'staff'));
    }

    public function move(Request $request, AdmissionEnquiry $lead): JsonResponse
    {
        $data = $request->validate([
            'stage_id' => ['required', 'integer'],
        ]);

        // Scoped find — 404s if the stage belongs to another school.
        $stage = LeadPipelineStage::findOrFail($data['stage_id']);

        if ($lead->pipeline_stage_id === $stage->id) {
            return response()->json(['ok' => true, 'unchanged' => true]);
        }

        $from = $lead->pipelineStage?->name ?? 'Unassigned';
        $lead->pipeline_stage_id = $stage->id;
        $lead->save();

        LeadActivity::create([
            'admission_enquiry_id' => $lead->id,
            'user_id' => auth()->id(),
            'type' => LeadActivity::TYPE_STAGE_CHANGE,
            'subject' => "Moved to {$stage->name}",
            'body' => "Stage changed from “{$from}” to “{$stage->name}”.",
            'meta' => ['from' => $from, 'to' => $stage->name, 'stage_id' => $stage->id],
        ]);

        return response()->json(['ok' => true]);
    }

    /** Active stages for a school, seeding defaults on first use. */
    private function stagesForSchool(int $schoolId)
    {
        $stages = LeadPipelineStage::where('is_active', true)->orderBy('sort_order')->get();
        if ($stages->isEmpty()) {
            LeadDefaults::ensureForSchool($schoolId);
            $stages = LeadPipelineStage::where('is_active', true)->orderBy('sort_order')->get();
        }

        return $stages;
    }
}
