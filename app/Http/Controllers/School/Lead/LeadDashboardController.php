<?php

namespace App\Http\Controllers\School\Lead;

use App\Http\Controllers\Controller;
use App\Models\AdmissionEnquiry;
use App\Models\Lead\LeadActivity;
use App\Models\Lead\LeadPipelineStage;
use App\Models\Lead\LeadSource;
use App\Services\Lead\LeadDefaults;
use Illuminate\Support\Carbon;

/**
 * Lead Management dashboard — funnel counts, conversion rate, source breakdown,
 * and open follow-up tasks. Graceful when a school has no data yet.
 */
class LeadDashboardController extends Controller
{
    public function index()
    {
        $schoolId = (int) auth()->user()->school_id;

        $stages = LeadPipelineStage::where('is_active', true)->orderBy('sort_order')->get();
        if ($stages->isEmpty()) {
            LeadDefaults::ensureForSchool($schoolId);
            $stages = LeadPipelineStage::where('is_active', true)->orderBy('sort_order')->get();
        }

        $entryStageId = optional(
            $stages->firstWhere('kind', LeadPipelineStage::KIND_LEAD) ?? $stages->first()
        )->id;

        // Count leads per stage (null bucket → entry stage).
        $rawCounts = AdmissionEnquiry::selectRaw('pipeline_stage_id, COUNT(*) as c')
            ->groupBy('pipeline_stage_id')->pluck('c', 'pipeline_stage_id');

        $nullCount = (int) ($rawCounts[null] ?? 0);
        $stageCounts = [];
        foreach ($stages as $stage) {
            $count = (int) ($rawCounts[$stage->id] ?? 0);
            if ($stage->id === $entryStageId) {
                $count += $nullCount;
            }
            $stageCounts[$stage->id] = $count;
        }

        $total = AdmissionEnquiry::count();
        $converted = AdmissionEnquiry::whereNotNull('converted_student_id')->count();
        $conversionRate = $total > 0 ? round(($converted / $total) * 100, 1) : 0.0;

        $startOfMonth = Carbon::now()->startOfMonth();
        $newThisMonth = AdmissionEnquiry::where('created_at', '>=', $startOfMonth)->count();
        $convertedThisMonth = AdmissionEnquiry::where('converted_at', '>=', $startOfMonth)->count();

        // Open + overdue follow-up tasks.
        $openTasks = LeadActivity::whereNotNull('due_at')->whereNull('completed_at')->count();
        $overdueTasks = LeadActivity::whereNotNull('due_at')->whereNull('completed_at')
            ->where('due_at', '<', now())->count();

        // Source breakdown (top sources by lead volume).
        $sourceBreakdown = AdmissionEnquiry::selectRaw('admission_source_id, COUNT(*) as c')
            ->groupBy('admission_source_id')->pluck('c', 'admission_source_id');
        $sources = LeadSource::orderBy('sort_order')->get()->map(function ($s) use ($sourceBreakdown) {
            return ['name' => $s->name, 'count' => (int) ($sourceBreakdown[$s->id] ?? 0)];
        })->filter(fn ($r) => $r['count'] > 0)->sortByDesc('count')->values();
        $unattributed = (int) ($sourceBreakdown[null] ?? 0);

        $maxStageCount = collect($stageCounts)->max() ?: 1;

        return view('school.lead.dashboard', compact(
            'stages', 'stageCounts', 'maxStageCount', 'total', 'converted', 'conversionRate',
            'newThisMonth', 'convertedThisMonth', 'openTasks', 'overdueTasks',
            'sources', 'unattributed'
        ));
    }

    public function guide()
    {
        return view('school.lead.guide');
    }
}
