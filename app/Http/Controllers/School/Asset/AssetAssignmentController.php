<?php

namespace App\Http\Controllers\School\Asset;

use App\Http\Controllers\Controller;
use App\Models\Asset;
use App\Models\AssetAssignment;
use App\Models\Department;
use App\Models\SchoolClass;
use App\Models\Staff;
use App\Services\Asset\AssetException;
use App\Services\Asset\AssetAssignmentService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;

class AssetAssignmentController extends Controller
{
    public function __construct(private readonly AssetAssignmentService $service)
    {
    }

    public function index(Request $request)
    {
        $status = $request->get('status', 'active');

        $query = AssetAssignment::with(['asset', 'assignable', 'assignedBy']);
        if (in_array($status, ['active', 'returned', 'transferred', 'lost'], true)) {
            $query->where('status', $status);
        }

        $assignments = $query->latest('assigned_date')->latest('id')->paginate(20)->withQueryString();

        // Assets available to allocate (in store). Pre-select one if linked from its page.
        $availableAssets = Asset::where('status', 'in_store')->orderBy('name')->get(['id', 'name', 'asset_tag']);
        $preselectAsset  = $request->filled('asset')
            ? Asset::where('id', (int) $request->asset)->first()
            : null;

        return view('school.asset.assignments.index', array_merge(
            compact('assignments', 'status', 'availableAssets', 'preselectAsset'),
            ['assignableOptions' => $this->assignableOptions(), 'conditions' => config('asset.conditions')]
        ));
    }

    public function store(Request $request)
    {
        $data = $this->validateAssign($request);

        try {
            $asset = Asset::findOrFail($data['asset_id']);
            $this->service->assign($asset, $data);

            return back()->with('success', "Asset “{$asset->name}” allocated to {$asset->fresh()->currentAssignment?->assignee_name}.");
        } catch (AssetException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        } catch (\Throwable $e) {
            Log::error('Asset: Failed to allocate asset.', ['error' => $e->getMessage()]);

            return back()->withInput()->with('error', 'Failed to allocate asset. Please try again.');
        }
    }

    public function return(Request $request, AssetAssignment $assignment)
    {
        $data = $request->validate([
            'condition_on_return' => ['nullable', Rule::in(array_keys(config('asset.conditions')))],
            'returned_date'       => 'nullable|date',
            'remarks'             => 'nullable|string|max:1000',
        ]);

        try {
            $this->service->returnAsset($assignment, $data);

            return back()->with('success', 'Asset marked as returned.');
        } catch (AssetException $e) {
            return back()->with('error', $e->getMessage());
        } catch (\Throwable $e) {
            Log::error('Asset: Failed to return asset.', ['id' => $assignment->id, 'error' => $e->getMessage()]);

            return back()->with('error', 'Failed to return asset. Please try again.');
        }
    }

    public function transfer(Request $request, AssetAssignment $assignment)
    {
        $data = $request->validate([
            'assignable_type'      => ['required', Rule::in(array_keys(config('asset.assignable_types')))],
            'assignable_id'        => 'required|integer',
            'condition_on_assign'  => ['nullable', Rule::in(array_keys(config('asset.conditions')))],
            'expected_return_date' => 'nullable|date',
            'remarks'              => 'nullable|string|max:1000',
        ]);

        try {
            $this->service->transfer($assignment, $data);

            return back()->with('success', 'Asset custody transferred.');
        } catch (AssetException $e) {
            return back()->with('error', $e->getMessage());
        } catch (\Throwable $e) {
            Log::error('Asset: Failed to transfer asset.', ['id' => $assignment->id, 'error' => $e->getMessage()]);

            return back()->with('error', 'Failed to transfer asset. Please try again.');
        }
    }

    // --- Helpers -------------------------------------------------------------

    private function validateAssign(Request $request): array
    {
        $schoolId = Auth::user()->school_id;

        return $request->validate([
            'asset_id'             => ['required', Rule::exists('assets', 'id')->where(fn ($q) => $q->where('school_id', $schoolId))],
            'assignable_type'      => ['required', Rule::in(array_keys(config('asset.assignable_types')))],
            'assignable_id'        => 'required|integer',
            'assigned_date'        => 'nullable|date',
            'expected_return_date' => 'nullable|date|after_or_equal:assigned_date',
            'condition_on_assign'  => ['nullable', Rule::in(array_keys(config('asset.conditions')))],
            'remarks'              => 'nullable|string|max:1000',
        ]);
    }

    /**
     * Bounded option lists for the holder pickers, as [{id,label}] lists per
     * type (lists avoid JSON int-key array/object ambiguity in the UI).
     */
    private function assignableOptions(): array
    {
        return [
            'staff'      => Staff::with('user')->get()
                ->map(fn (Staff $s) => ['id' => $s->id, 'label' => $s->user?->name ?? ('Staff #' . $s->id)])
                ->sortBy('label')->values()->all(),
            'department' => Department::orderBy('name')->get(['id', 'name'])
                ->map(fn (Department $d) => ['id' => $d->id, 'label' => $d->name])->all(),
            'class'      => SchoolClass::orderedByLevel()->get(['id', 'name'])
                ->map(fn (SchoolClass $c) => ['id' => $c->id, 'label' => $c->name])->all(),
        ];
    }
}
