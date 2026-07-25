<?php

namespace Tests\Feature\Asset;

use App\Services\Asset\AssetException;
use App\Services\Asset\AuditService;

class AssetAuditTest extends AssetTestCase
{
    private function service(): AuditService
    {
        return app(AuditService::class);
    }

    public function test_create_builds_a_line_per_in_scope_asset(): void
    {
        $room = 'Room ' . uniqid();
        $a = $this->makeAsset(['location' => $room]);
        $b = $this->makeAsset(['location' => $room]);
        $this->makeAsset(['location' => 'Elsewhere']); // out of scope

        $audit = $this->service()->create(['title' => 'Loc audit', 'scope' => 'location', 'location' => $room]);

        $this->assertSame(2, $audit->lines()->count());
        $this->assertEqualsCanonicalizing(
            [$a->id, $b->id],
            $audit->lines()->pluck('asset_id')->all()
        );
        // Expected location is snapshotted.
        $this->assertSame($room, $audit->lines()->first()->expected_location);
    }

    public function test_record_results_stamps_verifier(): void
    {
        $room  = 'Room ' . uniqid();
        $asset = $this->makeAsset(['location' => $room]);
        $audit = $this->service()->create(['title' => 'A', 'scope' => 'location', 'location' => $room]);
        $line  = $audit->lines()->first();

        $count = $this->service()->recordResults($audit, [$line->id => ['result' => 'present']]);

        $this->assertSame(1, $count);
        $line->refresh();
        $this->assertSame('present', $line->result);
        $this->assertSame($this->user->id, $line->verified_by);
        $this->assertNotNull($line->verified_at);
    }

    public function test_complete_reconciles_damaged_and_misplaced(): void
    {
        $room  = 'Room ' . uniqid();
        $dmg   = $this->makeAsset(['location' => $room, 'condition' => 'good']);
        $moved = $this->makeAsset(['location' => $room]);
        $audit = $this->service()->create(['title' => 'Recon', 'scope' => 'location', 'location' => $room]);

        $lines = $audit->lines()->with('asset')->get()->keyBy('asset_id');
        $this->service()->recordResults($audit, [
            $lines[$dmg->id]->id   => ['result' => 'damaged'],
            $lines[$moved->id]->id => ['result' => 'misplaced', 'found_location' => 'New Wing'],
        ]);

        $this->service()->complete($audit->fresh());

        $this->assertSame('completed', $audit->fresh()->status);
        $this->assertSame('damaged', $dmg->fresh()->condition);
        $this->assertSame('New Wing', $moved->fresh()->location);
        $this->assertSame('audit_verified', $moved->movements()->first()->movement_type);
    }

    public function test_cannot_record_on_closed_audit(): void
    {
        $room  = 'Room ' . uniqid();
        $this->makeAsset(['location' => $room]);
        $audit = $this->service()->create(['title' => 'Closed', 'scope' => 'location', 'location' => $room]);
        $this->service()->complete($audit);

        $this->expectException(AssetException::class);
        $this->service()->recordResults($audit->fresh(), [1 => ['result' => 'present']]);
    }
}
