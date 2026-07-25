<?php

namespace App\Http\Controllers\School\Asset;

use App\Http\Controllers\Controller;
use App\Models\Asset;
use App\Models\AssetMaintenance;
use App\Models\AssetMaintenanceSchedule;
use App\Models\InventorySupplier;
use App\Models\Staff;
use App\Services\Asset\AssetException;
use App\Services\Asset\MaintenanceService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class AssetMaintenanceController extends Controller
{
    public function __construct(private readonly MaintenanceService $service)
    {
    }

    public function index(Request $request)
    {
        $schedules = AssetMaintenanceSchedule::with(['asset', 'assignedTo', 'vendor'])
            ->orderBy('next_due_date')
            ->get();

        $logQuery = AssetMaintenance::with(['asset', 'performedBy', 'vendor']);
        if ($request->get('logs') === 'open') {
            $logQuery->open();
        }
        $logs = $logQuery->latest('reported_date')->latest('id')->paginate(15)->withQueryString();

        $preselectAsset = $request->filled('asset') ? Asset::find((int) $request->asset) : null;

        return view('school.asset.maintenance.index', array_merge(
            compact('schedules', 'logs', 'preselectAsset'),
            $this->formData()
        ));
    }

    // --- Schedules -----------------------------------------------------------

    public function storeSchedule(Request $request)
    {
        $data = $this->validateSchedule($request);

        try {
            $asset = Asset::findOrFail($data['asset_id']);
            $this->service->createSchedule($asset, $data);

            return back()->with('success', 'Maintenance schedule created.');
        } catch (\Throwable $e) {
            Log::error('Asset: Failed to create maintenance schedule.', ['error' => $e->getMessage()]);

            return back()->withInput()->with('error', 'Failed to create schedule. Please try again.');
        }
    }

    public function updateSchedule(Request $request, AssetMaintenanceSchedule $schedule)
    {
        $data = $this->validateSchedule($request, $schedule);

        try {
            unset($data['asset_id']); // an existing schedule stays on its asset
            $this->service->updateSchedule($schedule, $data);

            return back()->with('success', 'Maintenance schedule updated.');
        } catch (\Throwable $e) {
            Log::error('Asset: Failed to update maintenance schedule.', ['id' => $schedule->id, 'error' => $e->getMessage()]);

            return back()->withInput()->with('error', 'Failed to update schedule. Please try again.');
        }
    }

    public function destroySchedule(AssetMaintenanceSchedule $schedule)
    {
        try {
            $schedule->delete();

            return back()->with('success', 'Maintenance schedule deleted.');
        } catch (\Throwable $e) {
            Log::error('Asset: Failed to delete maintenance schedule.', ['id' => $schedule->id, 'error' => $e->getMessage()]);

            return back()->with('error', 'Failed to delete schedule. Please try again.');
        }
    }

    // --- Work logs -----------------------------------------------------------

    public function storeLog(Request $request)
    {
        $data = $this->validateLog($request);

        try {
            $asset = Asset::findOrFail($data['asset_id']);
            if ($request->hasFile('document')) {
                $data['document'] = $request->file('document')->store('assets/maintenance', 'public');
            }
            $this->service->logMaintenance($asset, $data);

            return back()->with('success', 'Maintenance recorded.');
        } catch (AssetException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        } catch (\Throwable $e) {
            Log::error('Asset: Failed to log maintenance.', ['error' => $e->getMessage()]);

            return back()->withInput()->with('error', 'Failed to record maintenance. Please try again.');
        }
    }

    public function completeLog(Request $request, AssetMaintenance $maintenance)
    {
        $data = $request->validate([
            'completed_date' => 'nullable|date',
            'action_taken'   => 'nullable|string|max:2000',
            'cost'           => 'nullable|numeric|min:0|max:99999999999',
            'remarks'        => 'nullable|string|max:1000',
        ]);

        try {
            $this->service->completeMaintenance($maintenance, $data);

            return back()->with('success', 'Maintenance marked as completed.');
        } catch (AssetException $e) {
            return back()->with('error', $e->getMessage());
        } catch (\Throwable $e) {
            Log::error('Asset: Failed to complete maintenance.', ['id' => $maintenance->id, 'error' => $e->getMessage()]);

            return back()->with('error', 'Failed to complete maintenance. Please try again.');
        }
    }

    public function cancelLog(AssetMaintenance $maintenance)
    {
        try {
            $this->service->cancelMaintenance($maintenance);

            return back()->with('success', 'Maintenance cancelled.');
        } catch (AssetException $e) {
            return back()->with('error', $e->getMessage());
        } catch (\Throwable $e) {
            Log::error('Asset: Failed to cancel maintenance.', ['id' => $maintenance->id, 'error' => $e->getMessage()]);

            return back()->with('error', 'Failed to cancel maintenance. Please try again.');
        }
    }

    // --- Helpers -------------------------------------------------------------

    private function formData(): array
    {
        return [
            'assets'      => Asset::whereNotIn('status', Asset::TERMINAL_STATUSES)->orderBy('name')->get(['id', 'name', 'asset_tag']),
            'responsibles'=> Staff::with('user')->get()
                ->filter(fn (Staff $s) => $s->user)
                ->mapWithKeys(fn (Staff $s) => [$s->user->id => $s->user->name])
                ->sort()->all(),
            'vendors'     => InventorySupplier::orderBy('name')->pluck('name', 'id')->all(),
            'types'       => ['preventive' => 'Preventive', 'calibration' => 'Calibration', 'inspection' => 'Inspection', 'servicing' => 'Servicing', 'repair' => 'Repair'],
            'frequencies' => ['one_time' => 'One-time', 'weekly' => 'Weekly', 'monthly' => 'Monthly', 'quarterly' => 'Quarterly', 'half_yearly' => 'Half-yearly', 'yearly' => 'Yearly', 'custom' => 'Custom (days)'],
        ];
    }

    private function validateSchedule(Request $request, ?AssetMaintenanceSchedule $schedule = null): array
    {
        $schoolId = Auth::user()->school_id;
        $scoped   = fn (string $table) => fn ($q) => $q->where('school_id', $schoolId);

        return $request->validate([
            'asset_id'             => ['required', Rule::exists('assets', 'id')->where($scoped('assets'))],
            'title'                => 'required|string|max:255',
            'maintenance_type'     => ['required', Rule::in(['preventive', 'calibration', 'inspection', 'servicing', 'repair'])],
            'frequency'            => ['required', Rule::in(['one_time', 'weekly', 'monthly', 'quarterly', 'half_yearly', 'yearly', 'custom'])],
            'interval_days'        => 'nullable|required_if:frequency,custom|integer|min:1|max:3650',
            'next_due_date'        => 'required|date',
            'assigned_to'          => ['nullable', Rule::exists('users', 'id')->where($scoped('users'))],
            'vendor_id'            => ['nullable', Rule::exists('inventory_suppliers', 'id')->where($scoped('inventory_suppliers'))],
            'estimated_cost'       => 'nullable|numeric|min:0|max:99999999999',
            'reminder_days_before' => 'nullable|integer|min:0|max:365',
            'is_active'            => 'nullable|boolean',
            'notes'                => 'nullable|string|max:1000',
        ]);
    }

    private function validateLog(Request $request): array
    {
        $schoolId = Auth::user()->school_id;
        $scoped   = fn (string $table) => fn ($q) => $q->where('school_id', $schoolId);

        return $request->validate([
            'asset_id'                      => ['required', Rule::exists('assets', 'id')->where($scoped('assets'))],
            'asset_maintenance_schedule_id' => ['nullable', Rule::exists('asset_maintenance_schedules', 'id')->where($scoped('asset_maintenance_schedules'))],
            'maintenance_type'              => ['required', Rule::in(['preventive', 'calibration', 'inspection', 'servicing', 'repair'])],
            'status'                        => ['required', Rule::in(['scheduled', 'in_progress', 'completed'])],
            'reported_date'                 => 'nullable|date',
            'scheduled_date'                => 'nullable|date',
            'completed_date'                => 'nullable|date',
            'performed_by'                  => ['nullable', Rule::exists('users', 'id')->where($scoped('users'))],
            'vendor_id'                     => ['nullable', Rule::exists('inventory_suppliers', 'id')->where($scoped('inventory_suppliers'))],
            'external_provider'             => 'nullable|string|max:255',
            'problem_description'           => 'required|string|max:2000',
            'action_taken'                  => 'nullable|string|max:2000',
            'cost'                          => 'nullable|numeric|min:0|max:99999999999',
            'document'                      => 'nullable|mimes:pdf,jpg,jpeg,png|max:4096',
            'remarks'                       => 'nullable|string|max:1000',
        ]);
    }
}
