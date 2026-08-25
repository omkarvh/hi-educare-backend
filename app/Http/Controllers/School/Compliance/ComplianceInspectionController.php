<?php

namespace App\Http\Controllers\School\Compliance;

use App\Http\Controllers\Controller;
use App\Models\ComplianceChecklistItem;
use App\Services\Compliance\FieldLayerService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Inspection checklists. Templates come from config; a school works through the
 * items enabled by its installed pack (checklistKeys) and their status/notes are
 * persisted. Gives principals a concrete "inspection-ready" workflow.
 */
class ComplianceInspectionController extends Controller
{
    public function __construct()
    {
        $this->middleware('permission:compliance.view')->only('index');
        $this->middleware('permission:compliance.manage')->only('update');
    }

    public function index(Request $request, FieldLayerService $fields)
    {
        $school     = Auth::user()->school;
        $templates  = config('compliance.inspection_checklists', []);
        $enabled    = $this->enabledKeys($school, $fields, $templates);

        $activeKey = $request->query('checklist');
        if (!in_array($activeKey, $enabled, true)) {
            $activeKey = $enabled[0] ?? null;
        }

        $template = $activeKey ? $templates[$activeKey] : null;
        $responses = $activeKey
            ? ComplianceChecklistItem::where('school_id', $school->id)->where('checklist_key', $activeKey)
                ->get()->keyBy('item_key')
            : collect();

        $progress = $template ? $this->progress($template, $responses) : ['done' => 0, 'total' => 0, 'percent' => 0];

        return view('school.compliance.inspections.index', [
            'templates' => $templates,
            'enabled'   => $enabled,
            'activeKey' => $activeKey,
            'template'  => $template,
            'responses' => $responses,
            'progress'  => $progress,
        ]);
    }

    public function update(Request $request, FieldLayerService $fields)
    {
        $school    = Auth::user()->school;
        $templates = config('compliance.inspection_checklists', []);
        $key       = $request->input('checklist');

        abort_unless(in_array($key, $this->enabledKeys($school, $fields, $templates), true), 404);

        $data = $request->validate([
            'items'          => 'nullable|array',
            'items.*.status' => 'nullable|in:done,pending,na',
            'items.*.note'   => 'nullable|string|max:1000',
        ]);

        // Only accept item keys that belong to this template.
        $validItems = collect($templates[$key]['sections'] ?? [])->flatMap(fn ($items) => array_keys($items))->all();

        foreach (($data['items'] ?? []) as $itemKey => $row) {
            if (!in_array($itemKey, $validItems, true)) {
                continue;
            }
            ComplianceChecklistItem::updateOrCreate(
                ['school_id' => $school->id, 'checklist_key' => $key, 'item_key' => $itemKey],
                [
                    'status'     => $row['status'] ?? 'pending',
                    'note'       => $row['note'] ?? null,
                    'updated_by' => Auth::id(),
                ]
            );
        }

        return redirect()
            ->route('school.compliance.inspections.index', ['checklist' => $key])
            ->with('success', 'Checklist saved.');
    }

    /** @return string[] checklist keys enabled by installed packs and present in config */
    private function enabledKeys($school, FieldLayerService $fields, array $templates): array
    {
        $keys = [];
        foreach ($fields->installedPacks($school) as $pack) {
            foreach ($pack->checklistKeys() as $k) {
                if (isset($templates[$k])) {
                    $keys[$k] = true;
                }
            }
        }
        return array_keys($keys);
    }

    private function progress(array $template, $responses): array
    {
        $total = 0;
        $done = 0;
        foreach ($template['sections'] as $items) {
            foreach ($items as $itemKey => $label) {
                $total++;
                $status = optional($responses->get($itemKey))->status;
                if (in_array($status, ['done', 'na'], true)) {
                    $done++;
                }
            }
        }
        return ['done' => $done, 'total' => $total, 'percent' => $total ? (int) round($done / $total * 100) : 0];
    }
}
