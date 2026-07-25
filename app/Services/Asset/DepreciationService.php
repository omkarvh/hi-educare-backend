<?php

namespace App\Services\Asset;

use App\Models\Asset;
use App\Models\AssetDepreciationEntry;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Depreciation engine. Posts a monthly ledger entry per asset, idempotently
 * (resumes from the last posted period; the unique period key is the backstop).
 * Supports straight-line, declining-balance and WDV. Never depreciates below
 * the salvage value, and prorates the first partial month by day count.
 *
 * Pure & deterministic: the period maths live in periodsFor() with no I/O, so
 * they are unit-testable in isolation. run()/runAll() add persistence.
 */
class DepreciationService
{
    /** Safety cap on generated periods (100 years of months). */
    private const MAX_PERIODS = 1200;

    public function __construct(private readonly AssetMovementRecorder $movements)
    {
    }

    /**
     * Post all missing monthly entries for one asset up to $asOf.
     *
     * @return AssetDepreciationEntry[]  the entries created (empty if up to date)
     */
    public function run(Asset $asset, ?Carbon $asOf = null): array
    {
        $this->assertDepreciable($asset);
        $asOf ??= Carbon::today();

        [$resumeAfterEnd, $opening, $accumulated] = $this->resumeState($asset);
        $rows = $this->periodsFor($asset, $asOf, $resumeAfterEnd, $opening, $accumulated);

        if (empty($rows)) {
            return [];
        }

        return DB::transaction(function () use ($asset, $rows) {
            $created = [];
            foreach ($rows as $r) {
                $created[] = AssetDepreciationEntry::create([
                    'school_id'                => $asset->school_id,
                    'asset_id'                 => $asset->id,
                    'period_start'             => $r['period_start'],
                    'period_end'               => $r['period_end'],
                    'financial_year'           => $r['financial_year'],
                    'method'                   => $asset->depreciation_method,
                    'opening_book_value'       => $r['opening'],
                    'depreciation_amount'      => $r['depreciation'],
                    'accumulated_depreciation' => $r['accumulated'],
                    'closing_book_value'       => $r['closing'],
                    'generated_by'             => 'system',
                ]);
            }

            $last = end($rows);
            $asset->update([
                'accumulated_depreciation' => $last['accumulated'],
                'current_book_value'       => $last['closing'],
                'last_depreciated_on'      => $last['period_end'],
            ]);

            $this->movements->record($asset, 'depreciation', [
                'remarks' => 'Depreciation posted through ' . $last['period_end']->format('M Y')
                    . ' (' . count($rows) . ' period' . (count($rows) > 1 ? 's' : '') . ').',
            ]);

            return $created;
        });
    }

    /**
     * Post depreciation for every eligible asset (used by the cron + bulk UI).
     * Mis-configured assets are skipped, not fatal.
     *
     * @return array{processed:int,entries:int,skipped:array<int,array{asset:string,reason:string}>}
     */
    public function runAll(?Carbon $asOf = null): array
    {
        $asOf ??= Carbon::today();
        $processed = 0;
        $entries   = 0;
        $skipped   = [];

        Asset::depreciable()->orderBy('id')->chunkById(200, function ($assets) use ($asOf, &$processed, &$entries, &$skipped) {
            foreach ($assets as $asset) {
                try {
                    $created = $this->run($asset, $asOf);
                    $processed++;
                    $entries += count($created);
                } catch (AssetException $e) {
                    $skipped[] = ['asset' => $asset->asset_tag . ' · ' . $asset->name, 'reason' => $e->getMessage()];
                }
            }
        });

        return compact('processed', 'entries', 'skipped');
    }

    /**
     * Compute (without persisting) the entries run() would create up to $asOf.
     * Used by the confirm/preview screen.
     *
     * @return array<int,array<string,mixed>>
     */
    public function pendingFor(Asset $asset, ?Carbon $asOf = null): array
    {
        $asOf ??= Carbon::today();
        if (! $this->isDepreciable($asset)) {
            return [];
        }
        [$resumeAfterEnd, $opening, $accumulated] = $this->resumeState($asset);

        return $this->periodsFor($asset, $asOf, $resumeAfterEnd, $opening, $accumulated);
    }

    /**
     * Full remaining projection from the asset's current state to fully
     * depreciated — for the per-asset schedule view (not persisted).
     *
     * @return array<int,array<string,mixed>>
     */
    public function forecast(Asset $asset): array
    {
        if (! $this->isDepreciable($asset)) {
            return [];
        }
        [$resumeAfterEnd, $opening, $accumulated] = $this->resumeState($asset);
        $until = Carbon::today()->addYears(100);

        return $this->periodsFor($asset, $until, $resumeAfterEnd, $opening, $accumulated);
    }

    // --- Core maths ----------------------------------------------------------

    /**
     * Generate monthly period computations until $until (inclusive of any month
     * whose period_end <= $until), starting after $resumeAfterEnd (or from the
     * asset's depreciation_start_date when null).
     *
     * @return array<int,array<string,mixed>>
     */
    private function periodsFor(Asset $asset, Carbon $until, ?Carbon $resumeAfterEnd, float $opening, float $accumulated): array
    {
        $cost    = (float) $asset->purchase_cost;
        $salvage = (float) $asset->salvage_value;
        $method  = $asset->depreciation_method;

        // Compare on whole days: a month whose end falls on $until must be
        // included (month-ends are 23:59:59, so normalise the bound up).
        $until = $until->copy()->endOfDay();

        if ($resumeAfterEnd) {
            $periodStart = $resumeAfterEnd->copy()->addDay()->startOfDay();
            $prorateFirst = false;
        } else {
            $periodStart = Carbon::parse($asset->depreciation_start_date)->copy()->startOfDay();
            $prorateFirst = true;
        }

        // Fixed monthly amount for straight line.
        $slMonthly = $method === 'straight_line' && $asset->useful_life_months
            ? ($cost - $salvage) / (int) $asset->useful_life_months
            : 0.0;
        $annualRate = (float) ($asset->depreciation_rate ?? 0) / 100;

        $rows = [];
        for ($i = 0; $i < self::MAX_PERIODS; $i++) {
            $periodEnd = $periodStart->copy()->endOfMonth();
            if ($periodEnd->gt($until)) {
                break;
            }
            if ($opening <= $salvage + 0.005) {
                break; // fully depreciated
            }

            $amount = $method === 'straight_line'
                ? $slMonthly
                : $opening * $annualRate / 12;

            if ($prorateFirst) {
                $daysInMonth  = $periodStart->daysInMonth;
                $daysCovered  = $periodEnd->day - $periodStart->day + 1;
                $amount       = $amount * $daysCovered / $daysInMonth;
                $prorateFirst = false;
            }

            // Never cross below salvage.
            $amount = min($amount, $opening - $salvage);
            $amount = round(max($amount, 0), 2);

            $closing     = round($opening - $amount, 2);
            $accumulated = round($accumulated + $amount, 2);

            $rows[] = [
                'period_start'   => $periodStart->copy(),
                'period_end'     => $periodEnd->copy(),
                'financial_year' => $this->financialYear($periodEnd),
                'opening'        => round($opening, 2),
                'depreciation'   => $amount,
                'accumulated'    => $accumulated,
                'closing'        => $closing,
            ];

            if ($amount <= 0) {
                break; // nothing further to depreciate — avoid spinning
            }

            $opening     = $closing;
            $periodStart = $periodEnd->copy()->addDay()->startOfDay();
        }

        return $rows;
    }

    /** @return array{0:?Carbon,1:float,2:float} [resumeAfterEnd, openingBasis, accumulatedBasis] */
    private function resumeState(Asset $asset): array
    {
        $last = $asset->depreciationEntries()->reorder()->orderByDesc('period_end')->first();

        if ($last) {
            return [Carbon::parse($last->period_end), (float) $last->closing_book_value, (float) $last->accumulated_depreciation];
        }

        $opening     = $asset->opening_book_value !== null ? (float) $asset->opening_book_value : (float) $asset->purchase_cost;
        $accumulated = max((float) $asset->purchase_cost - $opening, 0); // prior depreciation for mid-life imports

        return [null, $opening, $accumulated];
    }

    private function financialYear(Carbon $date): string
    {
        $startMonth = (int) config('asset.financial_year_start_month', 4);
        if ($startMonth <= 1) {
            return (string) $date->year . '-' . $date->year;
        }
        $startYear = $date->month >= $startMonth ? $date->year : $date->year - 1;

        return $startYear . '-' . ($startYear + 1);
    }

    // --- Guards --------------------------------------------------------------

    public function isDepreciable(Asset $asset): bool
    {
        try {
            $this->assertDepreciable($asset);

            return true;
        } catch (AssetException) {
            return false;
        }
    }

    private function assertDepreciable(Asset $asset): void
    {
        if ($asset->depreciation_method === 'none' || empty($asset->depreciation_method)) {
            throw new AssetDepreciationException('No depreciation method is set for this asset.');
        }
        if ($asset->status === 'disposed') {
            throw new AssetDepreciationException('This asset has been disposed and is no longer depreciated.');
        }
        if ((float) $asset->purchase_cost <= 0) {
            throw new AssetDepreciationException('A purchase cost is required to depreciate this asset.');
        }
        if (empty($asset->depreciation_start_date)) {
            throw new AssetDepreciationException('A depreciation start date is required.');
        }
        if ($asset->depreciation_method === 'straight_line' && (int) $asset->useful_life_months <= 0) {
            throw new AssetDepreciationException('Straight-line depreciation needs a useful life (in months).');
        }
        if (in_array($asset->depreciation_method, ['declining_balance', 'wdv'], true) && (float) $asset->depreciation_rate <= 0) {
            throw new AssetDepreciationException('Declining-balance / WDV depreciation needs an annual rate.');
        }
    }
}
