<?php

namespace App\Services\Asset;

use App\Models\Asset;
use App\Models\AssetMovement;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

/**
 * Single funnel for writing the append-only asset lifecycle ledger, so the
 * timeline is never bypassed. Every Asset* service routes movement writes here.
 */
class AssetMovementRecorder
{
    /**
     * @param  array{from_location?:?string,to_location?:?string,from_label?:?string,to_label?:?string,remarks?:?string}  $opts
     */
    public function record(Asset $asset, string $type, array $opts = [], ?Model $reference = null): AssetMovement
    {
        return AssetMovement::create([
            // Explicit school_id keeps this correct in console/queue contexts where
            // the BelongsToSchool auto-stamp (which relies on Auth) is unavailable.
            'school_id'      => $asset->school_id,
            'asset_id'       => $asset->id,
            'movement_type'  => $type,
            'from_location'  => $opts['from_location'] ?? null,
            'to_location'    => $opts['to_location'] ?? null,
            'from_label'     => $opts['from_label'] ?? null,
            'to_label'       => $opts['to_label'] ?? null,
            'reference_type' => $reference ? $reference->getMorphClass() : null,
            'reference_id'   => $reference?->getKey(),
            'moved_by'       => Auth::id(),
            'moved_at'       => now(),
            'remarks'        => $opts['remarks'] ?? null,
        ]);
    }
}
