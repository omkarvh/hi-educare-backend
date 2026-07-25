<?php

namespace Tests\Feature\Asset;

use App\Models\Department;
use App\Services\Asset\AssetAssignmentService;
use App\Services\Asset\AssetDisposalService;
use App\Services\Asset\AssetException;

class AssetDisposalTest extends AssetTestCase
{
    private function service(): AssetDisposalService
    {
        return app(AssetDisposalService::class);
    }

    public function test_request_is_pending_then_approve_finalises_with_gain_loss(): void
    {
        $asset = $this->makeAsset([
            'purchase_cost' => 12000, 'salvage_value' => 0, 'depreciation_method' => 'straight_line',
            'useful_life_months' => 120, 'depreciation_start_date' => '2025-01-01',
        ]);

        $disposal = $this->service()->request($asset, [
            'disposal_method' => 'sold', 'disposal_date' => '2026-06-09', 'reason' => 'EOL', 'realised_value' => 5000,
        ]);
        $this->assertSame('pending_approval', $disposal->status);

        $this->service()->approve($disposal->fresh());
        $asset->refresh();
        $disposal->refresh();

        // 17 complete months @ 100/mo to 2026-06-09 → book 10300; loss = 5000 - 10300.
        $this->assertSame('completed', $disposal->status);
        $this->assertSame('disposed', $asset->status);
        $this->assertEqualsWithDelta(10300.00, (float) $disposal->book_value_at_disposal, 0.01);
        $this->assertEqualsWithDelta(-5300.00, (float) $disposal->gain_loss, 0.01);
        $this->assertSame('disposed', $asset->movements()->first()->movement_type);
    }

    public function test_lost_method_marks_asset_lost(): void
    {
        $asset = $this->makeAsset(['purchase_cost' => 3000]);
        $d = $this->service()->request($asset, [
            'disposal_method' => 'lost', 'disposal_date' => now()->toDateString(), 'reason' => 'missing',
        ]);
        $this->service()->approve($d->fresh());

        $this->assertSame('lost', $asset->fresh()->status);
    }

    public function test_reject_keeps_asset_active(): void
    {
        $asset = $this->makeAsset(['purchase_cost' => 1000]);
        $d = $this->service()->request($asset, [
            'disposal_method' => 'scrapped', 'disposal_date' => now()->toDateString(), 'reason' => 'broken',
        ]);

        $this->service()->reject($d->fresh(), 'not approved');

        $this->assertSame('rejected', $d->fresh()->status);
        $this->assertSame('in_store', $asset->fresh()->status);
    }

    public function test_cannot_dispose_allocated_asset(): void
    {
        $asset = $this->makeAsset();
        $dept  = Department::create(['name' => 'Dept ' . uniqid()]);
        app(AssetAssignmentService::class)->assign($asset, ['assignable_type' => 'department', 'assignable_id' => $dept->id]);

        $this->expectException(AssetException::class);
        $this->service()->request($asset->fresh(), [
            'disposal_method' => 'sold', 'disposal_date' => now()->toDateString(), 'reason' => 'x',
        ]);
    }

    public function test_cannot_raise_second_live_disposal(): void
    {
        $asset = $this->makeAsset(['purchase_cost' => 100]);
        $this->service()->request($asset, [
            'disposal_method' => 'scrapped', 'disposal_date' => now()->toDateString(), 'reason' => 'one',
        ]);

        $this->expectException(AssetException::class);
        $this->service()->request($asset->fresh(), [
            'disposal_method' => 'scrapped', 'disposal_date' => now()->toDateString(), 'reason' => 'two',
        ]);
    }

    public function test_cannot_dispose_already_locked_asset(): void
    {
        $asset = $this->makeAsset(['status' => 'disposed']);

        $this->expectException(AssetException::class);
        $this->service()->request($asset, [
            'disposal_method' => 'sold', 'disposal_date' => now()->toDateString(), 'reason' => 'x',
        ]);
    }
}
