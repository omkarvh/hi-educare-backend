<?php

namespace App\Services\Asset;

use App\Models\Asset;
use App\Models\AssetAssignment;
use App\Models\Staff;
use App\Models\Student;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * Allocation lifecycle: assign → return / transfer. Every public method is
 * transactional, enforces the legal state transitions, keeps assets.status in
 * step with custody, and writes the movement ledger. Business-rule violations
 * raise AssetException (caught at the controller boundary, never a 500).
 */
class AssetAssignmentService
{
    public function __construct(private readonly AssetMovementRecorder $movements)
    {
    }

    /**
     * Allocate an in-store asset to a holder.
     *
     * @param  array{assignable_type:string,assignable_id:int,assigned_date?:?string,expected_return_date?:?string,condition_on_assign?:?string,remarks?:?string}  $data
     */
    public function assign(Asset $asset, array $data): AssetAssignment
    {
        $this->guardAssignable($asset);

        if ($asset->status === 'in_use') {
            throw AssetException::make('This asset is already allocated. Use “Transfer” to move it to a new holder.');
        }
        if ($asset->status === 'under_maintenance') {
            throw AssetException::make('This asset is under maintenance and cannot be allocated until it returns to store.');
        }

        return DB::transaction(function () use ($asset, $data) {
            $target = $this->resolveTarget($data['assignable_type'], (int) $data['assignable_id']);

            $assignment = new AssetAssignment([
                'asset_id'             => $asset->id,
                'assignee_name'        => $this->resolveName($target),
                'assigned_by'          => Auth::id(),
                'assigned_date'        => $data['assigned_date'] ?? now()->toDateString(),
                'expected_return_date' => $data['expected_return_date'] ?? null,
                'condition_on_assign'  => $data['condition_on_assign'] ?? $asset->condition ?? 'good',
                'status'               => 'active',
                'remarks'              => $data['remarks'] ?? null,
            ]);
            $assignment->school_id = $asset->school_id;
            $assignment->assignable()->associate($target);
            $assignment->save();

            $asset->update(['status' => 'in_use']);

            $this->movements->record($asset, 'assigned', [
                'to_label' => $assignment->assignee_name,
                'remarks'  => $data['remarks'] ?? 'Asset allocated.',
            ], $assignment);

            return $assignment;
        });
    }

    /**
     * Return an active allocation back to store.
     *
     * @param  array{condition_on_return?:?string,returned_date?:?string,remarks?:?string}  $data
     */
    public function returnAsset(AssetAssignment $assignment, array $data = []): AssetAssignment
    {
        if ($assignment->status !== 'active') {
            throw AssetException::make('Only an active allocation can be returned.');
        }

        return DB::transaction(function () use ($assignment, $data) {
            $asset = $assignment->asset;

            $assignment->update([
                'returned_date'       => $data['returned_date'] ?? now()->toDateString(),
                'condition_on_return' => $data['condition_on_return'] ?? null,
                'received_back_by'    => Auth::id(),
                'status'              => 'returned',
                'remarks'             => $data['remarks'] ?? $assignment->remarks,
            ]);

            $assetUpdates = ['status' => 'in_store'];
            if (! empty($data['condition_on_return'])) {
                $assetUpdates['condition'] = $data['condition_on_return'];
            }
            $asset->update($assetUpdates);

            $this->movements->record($asset, 'returned', [
                'from_label' => $assignment->assignee_name,
                'remarks'    => $data['remarks'] ?? 'Asset returned to store.',
            ], $assignment);

            return $assignment;
        });
    }

    /**
     * Move an actively-held asset to a new holder in one step (closes the
     * current allocation, opens a new one — the asset never leaves custody).
     *
     * @param  array{assignable_type:string,assignable_id:int,condition_on_assign?:?string,expected_return_date?:?string,remarks?:?string}  $data
     */
    public function transfer(AssetAssignment $current, array $data): AssetAssignment
    {
        if ($current->status !== 'active') {
            throw AssetException::make('Only an active allocation can be transferred.');
        }

        return DB::transaction(function () use ($current, $data) {
            $asset  = $current->asset;
            $target = $this->resolveTarget($data['assignable_type'], (int) $data['assignable_id']);

            $current->update([
                'returned_date'    => now()->toDateString(),
                'received_back_by' => Auth::id(),
                'status'           => 'transferred',
            ]);

            $new = new AssetAssignment([
                'asset_id'             => $asset->id,
                'assignee_name'        => $this->resolveName($target),
                'assigned_by'          => Auth::id(),
                'assigned_date'        => now()->toDateString(),
                'expected_return_date' => $data['expected_return_date'] ?? null,
                'condition_on_assign'  => $data['condition_on_assign'] ?? $asset->condition ?? 'good',
                'status'               => 'active',
                'remarks'              => $data['remarks'] ?? null,
            ]);
            $new->school_id = $asset->school_id;
            $new->assignable()->associate($target);
            $new->save();

            // Asset remains in_use throughout.
            $this->movements->record($asset, 'transferred', [
                'from_label' => $current->assignee_name,
                'to_label'   => $new->assignee_name,
                'remarks'    => $data['remarks'] ?? 'Custody transferred.',
            ], $new);

            return $new;
        });
    }

    // --- Helpers -------------------------------------------------------------

    private function guardAssignable(Asset $asset): void
    {
        if ($asset->is_locked) {
            throw AssetException::make('This asset is ' . $asset->status_label . ' and can no longer be allocated.');
        }
    }

    /** Resolve a holder model, tenant-scoped (cross-tenant ids resolve to null → error). */
    private function resolveTarget(string $type, int $id): Model
    {
        $map = config('asset.assignable_types', []);
        if (! isset($map[$type]['model'])) {
            throw AssetException::make('Invalid assignee type.');
        }

        /** @var class-string<Model> $modelClass */
        $modelClass = $map[$type]['model'];
        $target     = $modelClass::find($id); // BelongsToSchool global scope filters by school

        if (! $target) {
            throw AssetException::make('The selected assignee was not found.');
        }

        return $target;
    }

    private function resolveName(Model $model): string
    {
        return match (true) {
            $model instanceof Staff   => $model->user?->name ?? ('Staff #' . $model->getKey()),
            $model instanceof Student => trim(($model->first_name ?? '') . ' ' . ($model->last_name ?? '')) ?: ('Student #' . $model->getKey()),
            default                   => $model->name ?? (class_basename($model) . ' #' . $model->getKey()),
        };
    }
}
