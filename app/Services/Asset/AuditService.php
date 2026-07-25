<?php

namespace App\Services\Asset;

use App\Models\Asset;
use App\Models\AssetAudit;
use App\Models\AssetAuditLine;
use App\Support\AcademicContext;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * Physical-verification (stock-take) sessions. Builds a line per in-scope asset
 * with a snapshot of where/with-whom it is expected, lets the verifier mark each
 * result (typically by scanning the QR tag), and reconciles findings on close.
 */
class AuditService
{
    public function __construct(private readonly AssetMovementRecorder $movements)
    {
    }

    public function create(array $data): AssetAudit
    {
        return DB::transaction(function () use ($data) {
            $audit = new AssetAudit($data);
            $audit->school_id           = Auth::user()->school_id;
            $audit->conducted_by        = Auth::id();
            $audit->status              = 'open';
            $audit->started_at          = now();
            $audit->academic_session_id = AcademicContext::getSessionId();
            $audit->save();

            // Build one line per in-scope, non-disposed asset.
            $query = Asset::query()->where('status', '!=', 'disposed')->with('currentAssignment');
            if ($audit->scope === 'category' && $audit->asset_category_id) {
                $query->where('asset_category_id', $audit->asset_category_id);
            } elseif ($audit->scope === 'location' && $audit->location) {
                $query->where('location', $audit->location);
            }

            $query->chunkById(500, function ($assets) use ($audit) {
                foreach ($assets as $asset) {
                    AssetAuditLine::create([
                        'school_id'         => $audit->school_id,
                        'asset_audit_id'    => $audit->id,
                        'asset_id'          => $asset->id,
                        'expected_location' => $asset->location,
                        'expected_holder'   => $asset->currentAssignment?->assignee_name,
                        'result'            => 'pending',
                    ]);
                }
            });

            return $audit;
        });
    }

    /**
     * Apply verifier results.
     *
     * @param  array<int,array{result?:string,found_location?:?string,remark?:?string}>  $results  keyed by line id
     */
    public function recordResults(AssetAudit $audit, array $results): int
    {
        if ($audit->status !== 'open') {
            throw AssetException::make('This audit is closed and can no longer be edited.');
        }

        $valid   = ['pending', 'present', 'missing', 'misplaced', 'damaged'];
        $updated = 0;

        DB::transaction(function () use ($audit, $results, $valid, &$updated) {
            foreach ($audit->lines as $line) {
                if (! array_key_exists($line->id, $results)) {
                    continue;
                }
                $r      = $results[$line->id];
                $result = $r['result'] ?? 'pending';
                if (! in_array($result, $valid, true)) {
                    continue;
                }

                $line->update([
                    'result'         => $result,
                    'found_location' => $r['found_location'] ?? null,
                    'remark'         => $r['remark'] ?? null,
                    'verified_by'    => $result === 'pending' ? null : Auth::id(),
                    'verified_at'    => $result === 'pending' ? null : now(),
                ]);
                $updated++;
            }
        });

        return $updated;
    }

    /** Close the session and reconcile findings back onto the assets. */
    public function complete(AssetAudit $audit): AssetAudit
    {
        if ($audit->status !== 'open') {
            throw AssetException::make('This audit is already closed.');
        }

        return DB::transaction(function () use ($audit) {
            $audit->load('lines.asset');

            foreach ($audit->lines as $line) {
                $asset = $line->asset;
                if (! $asset) {
                    continue;
                }

                // Damaged → reflect condition.
                if ($line->result === 'damaged' && $asset->condition !== 'damaged') {
                    $asset->update(['condition' => 'damaged']);
                }

                // Misplaced with a found location → correct it and log the move.
                if ($line->result === 'misplaced' && $line->found_location && $line->found_location !== $asset->location) {
                    $from = $asset->location;
                    $asset->update(['location' => $line->found_location]);
                    $this->movements->record($asset, 'audit_verified', [
                        'from_location' => $from,
                        'to_location'   => $line->found_location,
                        'remarks'       => 'Location corrected during audit “' . $audit->title . '”.',
                    ], $audit);
                }
            }

            $audit->update(['status' => 'completed', 'completed_at' => now()]);

            return $audit;
        });
    }
}
