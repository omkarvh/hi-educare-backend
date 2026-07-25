<?php

namespace Tests\Feature\Asset;

use App\Services\Asset\AssetDepreciationException;
use App\Services\Asset\DepreciationService;
use Illuminate\Support\Carbon;

class AssetDepreciationTest extends AssetTestCase
{
    private function service(): DepreciationService
    {
        return app(DepreciationService::class);
    }

    public function test_straight_line_math_and_book_value(): void
    {
        $asset = $this->makeAsset([
            'purchase_cost' => 60000, 'salvage_value' => 0, 'depreciation_method' => 'straight_line',
            'useful_life_months' => 60, 'depreciation_start_date' => '2025-01-01',
        ]);

        $created = $this->service()->run($asset, Carbon::parse('2025-06-30'));
        $asset->refresh();

        $this->assertCount(6, $created);                                             // Jan–Jun
        $this->assertEqualsWithDelta(6000.00, (float) $asset->accumulated_depreciation, 0.01);
        $this->assertEqualsWithDelta(54000.00, (float) $asset->current_book_value, 0.01);
        $this->assertSame('2025-06-30', $asset->last_depreciated_on->toDateString());
    }

    public function test_written_down_value_math(): void
    {
        $asset = $this->makeAsset([
            'purchase_cost' => 100000, 'salvage_value' => 0, 'depreciation_method' => 'wdv',
            'depreciation_rate' => 12, 'depreciation_start_date' => '2025-01-01',
        ]);

        $created = $this->service()->run($asset, Carbon::parse('2025-03-31'));

        // 100000→99000→98010→97029.90 at 1%/month.
        $this->assertCount(3, $created);
        $this->assertEqualsWithDelta(97029.90, (float) $asset->fresh()->current_book_value, 0.01);
    }

    public function test_first_partial_month_is_prorated(): void
    {
        $asset = $this->makeAsset([
            'purchase_cost' => 12000, 'salvage_value' => 0, 'depreciation_method' => 'straight_line',
            'useful_life_months' => 12, 'depreciation_start_date' => '2025-01-16',
        ]);

        $created = $this->service()->run($asset, Carbon::parse('2025-02-28'));

        $this->assertCount(2, $created);
        $this->assertEqualsWithDelta(516.13, (float) $created[0]->depreciation_amount, 0.01); // 1000 * 16/31
        $this->assertEqualsWithDelta(1000.00, (float) $created[1]->depreciation_amount, 0.01);
    }

    public function test_never_depreciates_below_salvage(): void
    {
        $asset = $this->makeAsset([
            'purchase_cost' => 10000, 'salvage_value' => 9500, 'depreciation_method' => 'straight_line',
            'useful_life_months' => 60, 'depreciation_start_date' => '2025-01-01',
        ]);

        $this->service()->run($asset, Carbon::parse('2035-12-31'));

        $this->assertEqualsWithDelta(9500.00, (float) $asset->fresh()->current_book_value, 0.01);
    }

    public function test_run_is_idempotent(): void
    {
        $asset = $this->makeAsset([
            'purchase_cost' => 24000, 'salvage_value' => 0, 'depreciation_method' => 'straight_line',
            'useful_life_months' => 24, 'depreciation_start_date' => '2025-01-01',
        ]);

        $first  = $this->service()->run($asset, Carbon::parse('2025-04-30'));
        $second = $this->service()->run($asset->fresh(), Carbon::parse('2025-04-30'));

        $this->assertCount(4, $first);
        $this->assertCount(0, $second); // already up to date
    }

    public function test_guards_reject_misconfigured_assets(): void
    {
        $none = $this->makeAsset(['depreciation_method' => 'none', 'purchase_cost' => 5000]);
        $this->assertFalse($this->service()->isDepreciable($none));

        $noLife = $this->makeAsset([
            'purchase_cost' => 5000, 'depreciation_method' => 'straight_line', 'depreciation_start_date' => '2025-01-01',
        ]);
        $this->assertFalse($this->service()->isDepreciable($noLife));

        $this->expectException(AssetDepreciationException::class);
        $this->service()->run($noLife, Carbon::parse('2025-06-30'));
    }

    public function test_run_all_processes_good_and_skips_bad(): void
    {
        $good = $this->makeAsset([
            'purchase_cost' => 12000, 'salvage_value' => 0, 'depreciation_method' => 'straight_line',
            'useful_life_months' => 12, 'depreciation_start_date' => '2025-01-01',
        ]);
        $bad = $this->makeAsset([
            'purchase_cost' => 9000, 'depreciation_method' => 'straight_line', // no life/start
        ]);

        $this->service()->runAll(Carbon::parse('2025-03-31'));

        $this->assertGreaterThan(0, $good->fresh()->depreciationEntries()->count());
        $this->assertSame(0, $bad->fresh()->depreciationEntries()->count());
    }
}
