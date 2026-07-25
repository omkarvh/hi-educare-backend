<?php

namespace App\Services\Asset;

use App\Models\Asset;
use App\Models\AssetMaintenance;
use App\Models\AssetMaintenanceSchedule;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * Maintenance lifecycle: preventive schedules + corrective work logs. Keeps
 * assets.status in step (in service ↔ under_maintenance), rolls schedules
 * forward on completion, and writes the movement ledger. Rule violations raise
 * AssetException (handled at the controller boundary).
 */
class MaintenanceService
{
    public function __construct(private readonly AssetMovementRecorder $movements)
    {
    }

    // --- Schedules -----------------------------------------------------------

    public function createSchedule(Asset $asset, array $data): AssetMaintenanceSchedule
    {
        $schedule = new AssetMaintenanceSchedule($data);
        $schedule->school_id = $asset->school_id;
        $schedule->asset_id  = $asset->id;

        if (empty($schedule->next_due_date)) {
            $schedule->next_due_date = $this->computeNextDue(Carbon::today(), $schedule->frequency, $schedule->interval_days)
                ?? Carbon::today();
        }
        $schedule->save();

        return $schedule;
    }

    public function updateSchedule(AssetMaintenanceSchedule $schedule, array $data): AssetMaintenanceSchedule
    {
        $schedule->update($data);

        return $schedule;
    }

    // --- Work logs -----------------------------------------------------------

    /**
     * Create a work log. $data['status'] decides the effect:
     *  - scheduled   → planned work order, no asset change
     *  - in_progress → asset taken out of service (under_maintenance)
     *  - completed   → recorded as done (schedule rolls forward)
     */
    public function logMaintenance(Asset $asset, array $data): AssetMaintenance
    {
        $status = $data['status'] ?? 'scheduled';

        if ($status === 'in_progress' && $asset->is_locked) {
            throw AssetException::make('This asset is ' . $asset->status_label . ' and cannot be sent for maintenance.');
        }

        return DB::transaction(function () use ($asset, $data, $status) {
            $m = new AssetMaintenance($data);
            $m->school_id     = $asset->school_id;
            $m->asset_id      = $asset->id;
            $m->status        = $status;
            $m->reported_date = $data['reported_date'] ?? now()->toDateString();
            if ($status === 'completed') {
                $m->completed_date = $data['completed_date'] ?? now()->toDateString();
                $m->performed_by ??= Auth::id();
            }
            $m->save();

            if ($status === 'in_progress') {
                $asset->update(['status' => 'under_maintenance']);
                $this->movements->record($asset, 'maintenance_out', [
                    'remarks' => 'Sent for ' . str_replace('_', ' ', $m->maintenance_type) . '.',
                ], $m);
            } elseif ($status === 'completed') {
                $this->afterComplete($asset, $m);
            }

            return $m;
        });
    }

    public function completeMaintenance(AssetMaintenance $m, array $data): AssetMaintenance
    {
        if ($m->status === 'completed') {
            throw AssetException::make('This maintenance is already completed.');
        }
        if ($m->status === 'cancelled') {
            throw AssetException::make('A cancelled maintenance cannot be completed.');
        }

        return DB::transaction(function () use ($m, $data) {
            $asset = $m->asset;

            $m->update([
                'status'         => 'completed',
                'completed_date' => $data['completed_date'] ?? now()->toDateString(),
                'action_taken'   => $data['action_taken'] ?? $m->action_taken,
                'cost'           => $data['cost'] ?? $m->cost,
                'performed_by'   => $m->performed_by ?? Auth::id(),
                'remarks'        => $data['remarks'] ?? $m->remarks,
            ]);

            // Return the asset to service if this work had taken it out.
            if ($asset->status === 'under_maintenance') {
                $asset->update(['status' => $this->restoreStatus($asset)]);
            }

            $this->afterComplete($asset, $m);

            return $m;
        });
    }

    public function cancelMaintenance(AssetMaintenance $m): AssetMaintenance
    {
        if (in_array($m->status, ['completed', 'cancelled'], true)) {
            throw AssetException::make('This maintenance can no longer be cancelled.');
        }

        return DB::transaction(function () use ($m) {
            $asset         = $m->asset;
            $wasInProgress = $m->status === 'in_progress';
            $m->update(['status' => 'cancelled']);

            if ($wasInProgress && $asset->status === 'under_maintenance') {
                $asset->update(['status' => $this->restoreStatus($asset)]);
                $this->movements->record($asset, 'maintenance_in', ['remarks' => 'Maintenance cancelled.'], $m);
            }

            return $m;
        });
    }

    // --- Helpers -------------------------------------------------------------

    /** Records the completion event and rolls a linked schedule forward. */
    private function afterComplete(Asset $asset, AssetMaintenance $m): void
    {
        $note = 'Maintenance completed' . ((float) $m->cost > 0 ? ' (cost ' . number_format((float) $m->cost, 2) . ')' : '') . '.';
        $this->movements->record($asset, 'maintenance_in', ['remarks' => $note], $m);

        if ($schedule = $m->schedule) {
            $completed = $m->completed_date ? Carbon::parse($m->completed_date) : Carbon::today();
            $schedule->last_performed_date = $completed;

            if ($schedule->frequency === 'one_time') {
                $schedule->is_active = false;
            } else {
                $schedule->next_due_date = $this->computeNextDue($completed, $schedule->frequency, $schedule->interval_days)
                    ?? $schedule->next_due_date;
            }
            $schedule->save();
        }
    }

    /** An asset still held by someone returns to in_use; otherwise to store. */
    private function restoreStatus(Asset $asset): string
    {
        return $asset->currentAssignment()->exists() ? 'in_use' : 'in_store';
    }

    public function computeNextDue(Carbon $from, string $frequency, ?int $intervalDays): ?Carbon
    {
        return match ($frequency) {
            'weekly'      => $from->copy()->addWeek(),
            'monthly'     => $from->copy()->addMonthNoOverflow(),
            'quarterly'   => $from->copy()->addMonthsNoOverflow(3),
            'half_yearly' => $from->copy()->addMonthsNoOverflow(6),
            'yearly'      => $from->copy()->addYearNoOverflow(),
            'custom'      => $intervalDays ? $from->copy()->addDays($intervalDays) : null,
            default       => null, // one_time
        };
    }
}
