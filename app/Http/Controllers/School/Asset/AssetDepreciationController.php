<?php

namespace App\Http\Controllers\School\Asset;

use App\Http\Controllers\Controller;
use App\Models\Asset;
use App\Models\AssetDepreciationEntry;
use App\Services\Asset\AssetException;
use App\Services\Asset\DepreciationService;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Log;

class AssetDepreciationController extends Controller
{
    public function __construct(private readonly DepreciationService $service)
    {
    }

    /** Depreciation register + summary + "run" entry point. */
    public function index(Request $request)
    {
        $query = AssetDepreciationEntry::with('asset');

        if ($request->filled('financial_year')) {
            $query->where('financial_year', $request->financial_year);
        }
        if ($request->filled('asset')) {
            $query->where('asset_id', (int) $request->asset);
        }

        $entries = $query->orderByDesc('period_end')->orderBy('asset_id')->paginate(25)->withQueryString();

        $depreciableCount = Asset::depreciable()->count();
        $totalAccumulated = (float) Asset::sum('accumulated_depreciation');
        $netBookValue     = (float) Asset::selectRaw('SUM(COALESCE(current_book_value, purchase_cost, 0)) as v')->value('v');

        $financialYears = AssetDepreciationEntry::select('financial_year')
            ->distinct()->orderByDesc('financial_year')->pluck('financial_year');

        return view('school.asset.depreciation.index', compact(
            'entries', 'depreciableCount', 'totalAccumulated', 'netBookValue', 'financialYears'
        ));
    }

    /** Dry-run: show what would be posted up to the chosen date, then confirm. */
    public function preview(Request $request)
    {
        $request->validate(['as_of' => 'nullable|date']);
        $asOf = $request->filled('as_of') ? Carbon::parse($request->as_of) : Carbon::today();

        $pending = [];
        $skipped = [];
        $grandTotal = 0.0;

        Asset::depreciable()->orderBy('name')->chunkById(200, function ($assets) use ($asOf, &$pending, &$skipped, &$grandTotal) {
            foreach ($assets as $asset) {
                if (! $this->service->isDepreciable($asset)) {
                    $skipped[] = $asset;
                    continue;
                }
                $rows = $this->service->pendingFor($asset, $asOf);
                if (empty($rows)) {
                    continue;
                }
                $total = array_sum(array_column($rows, 'depreciation'));
                $grandTotal += $total;
                $last = end($rows);
                $pending[] = [
                    'asset'       => $asset,
                    'periods'     => count($rows),
                    'total'       => $total,
                    'closing'     => $last['closing'],
                    'through'     => $last['period_end'],
                ];
            }
        });

        return view('school.asset.depreciation.preview', [
            'asOf'       => $asOf,
            'pending'    => $pending,
            'skipped'    => $skipped,
            'grandTotal' => $grandTotal,
        ]);
    }

    /** Persist depreciation up to the chosen date (all eligible assets, or one). */
    public function run(Request $request)
    {
        $request->validate([
            'as_of'    => 'nullable|date',
            'asset_id' => 'nullable|integer',
        ]);
        $asOf = $request->filled('as_of') ? Carbon::parse($request->as_of) : Carbon::today();

        try {
            if ($request->filled('asset_id')) {
                $asset = Asset::findOrFail((int) $request->asset_id);
                $created = $this->service->run($asset, $asOf);

                return back()->with('success', count($created)
                    ? 'Posted ' . count($created) . ' depreciation period(s) for ' . $asset->name . '.'
                    : $asset->name . ' is already depreciated up to date.');
            }

            $summary = $this->service->runAll($asOf);
            $msg = "Depreciation run complete: {$summary['entries']} entry(ies) across {$summary['processed']} asset(s).";
            if (! empty($summary['skipped'])) {
                $msg .= ' ' . count($summary['skipped']) . ' skipped (incomplete config).';
            }

            return redirect()->route('school.assets.depreciation.index')->with('success', $msg);
        } catch (AssetException $e) {
            return back()->with('error', $e->getMessage());
        } catch (\Throwable $e) {
            Log::error('Asset: Depreciation run failed.', ['error' => $e->getMessage()]);

            return back()->with('error', 'Depreciation run failed. Please try again.');
        }
    }

    /** Per-asset posted ledger + remaining projection. */
    public function schedule(Asset $asset)
    {
        $posted        = $asset->depreciationEntries()->get();
        $forecast      = $this->service->forecast($asset);
        $isDepreciable = $this->service->isDepreciable($asset);

        return view('school.asset.depreciation.schedule', compact('asset', 'posted', 'forecast', 'isDepreciable'));
    }
}
