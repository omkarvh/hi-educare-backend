<?php

namespace App\Services\Asset;

use App\Models\Asset;
use App\Models\AssetDisposal;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * Disposal / retirement workflow with an approval gate (segregation of duties).
 * On approval: posts final depreciation to the disposal date, snapshots the
 * book value, computes gain/loss, locks the asset, and writes the ledger.
 */
class AssetDisposalService
{
    public function __construct(
        private readonly DepreciationService $depreciation,
        private readonly AssetMovementRecorder $movements,
    ) {
    }

    public function request(Asset $asset, array $data): AssetDisposal
    {
        $this->guardDisposable($asset);

        $disposal = new AssetDisposal($data);
        $disposal->school_id    = $asset->school_id;
        $disposal->asset_id     = $asset->id;
        $disposal->requested_by = Auth::id();
        $disposal->status       = 'pending_approval';
        $disposal->save();

        return $disposal;
    }

    public function approve(AssetDisposal $disposal): AssetDisposal
    {
        if ($disposal->status !== 'pending_approval') {
            throw AssetException::make('Only a pending disposal can be approved.');
        }

        return DB::transaction(function () use ($disposal) {
            $asset = $disposal->asset;
            if ($asset->is_locked) {
                throw AssetException::make('This asset is already ' . $asset->status_label . '.');
            }

            // Post final depreciation up to the disposal date (skip if not eligible).
            try {
                $this->depreciation->run($asset, Carbon::parse($disposal->disposal_date));
                $asset->refresh();
            } catch (AssetException) {
                // not depreciable — book value stays as-is
            }

            $book     = (float) ($asset->current_book_value ?? $asset->purchase_cost ?? 0);
            $realised = (float) ($disposal->realised_value ?? 0);

            $disposal->update([
                'book_value_at_disposal' => round($book, 2),
                'gain_loss'              => round($realised - $book, 2),
                'approved_by'            => Auth::id(),
                'status'                 => 'completed',
            ]);

            $asset->update(['status' => $disposal->disposal_method === 'lost' ? 'lost' : 'disposed']);

            $gl = $disposal->gain_loss;
            $this->movements->record($asset, 'disposed', [
                'remarks' => 'Disposed (' . $disposal->method_label . '). Book ' . number_format($book, 2)
                    . '; ' . ($gl >= 0 ? 'gain' : 'loss') . ' ' . number_format(abs($gl), 2) . '.',
            ], $disposal);

            return $disposal;
        });
    }

    public function reject(AssetDisposal $disposal, ?string $remarks = null): AssetDisposal
    {
        if ($disposal->status !== 'pending_approval') {
            throw AssetException::make('Only a pending disposal can be rejected.');
        }

        $disposal->update([
            'status'      => 'rejected',
            'approved_by' => Auth::id(),
            'remarks'     => $remarks ?: $disposal->remarks,
        ]);

        return $disposal;
    }

    private function guardDisposable(Asset $asset): void
    {
        if ($asset->is_locked) {
            throw AssetException::make('This asset is already ' . $asset->status_label . ' and cannot be disposed again.');
        }
        if ($asset->activeDisposal()->exists()) {
            throw AssetException::make('A disposal request already exists for this asset.');
        }
        if ($asset->currentAssignment()->exists()) {
            throw AssetException::make('This asset is currently allocated. Return it before raising a disposal.');
        }
    }
}
