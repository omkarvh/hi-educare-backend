<?php

namespace Tests\Feature\Asset;

use App\Models\AssetMaintenanceSchedule;
use App\Models\Department;
use App\Services\Asset\AssetAssignmentService;
use App\Services\Asset\AssetException;
use App\Services\Asset\MaintenanceService;
use Illuminate\Support\Carbon;

class AssetMaintenanceTest extends AssetTestCase
{
    private function service(): MaintenanceService
    {
        return app(MaintenanceService::class);
    }

    public function test_create_schedule_and_compute_next_due(): void
    {
        $asset = $this->makeAsset();
        $sch   = $this->service()->createSchedule($asset, [
            'title' => 'AC service', 'maintenance_type' => 'servicing',
            'frequency' => 'monthly', 'next_due_date' => '2025-01-01',
        ]);

        $this->assertSame('2025-01-01', $sch->next_due_date->toDateString());
        $this->assertEquals(
            Carbon::parse('2025-01-10')->addMonthNoOverflow()->toDateString(),
            $this->service()->computeNextDue(Carbon::parse('2025-01-10'), 'monthly', null)->toDateString()
        );
    }

    public function test_in_progress_takes_asset_out_of_service(): void
    {
        $asset = $this->makeAsset();
        $this->service()->logMaintenance($asset, [
            'status' => 'in_progress', 'maintenance_type' => 'repair', 'problem_description' => 'noisy',
        ]);

        $this->assertSame('under_maintenance', $asset->fresh()->status);
        $this->assertSame('maintenance_out', $asset->movements()->first()->movement_type);
    }

    public function test_complete_restores_status_and_rolls_schedule(): void
    {
        $asset = $this->makeAsset();
        $sch   = $this->service()->createSchedule($asset, [
            'title' => 'Quarterly', 'maintenance_type' => 'preventive',
            'frequency' => 'monthly', 'next_due_date' => '2025-01-01',
        ]);
        $m = $this->service()->logMaintenance($asset, [
            'status' => 'in_progress', 'maintenance_type' => 'preventive',
            'problem_description' => 'routine', 'asset_maintenance_schedule_id' => $sch->id,
        ]);

        $this->service()->completeMaintenance($m, ['completed_date' => '2025-01-05', 'cost' => 500]);

        $this->assertSame('in_store', $asset->fresh()->status);
        $sch->refresh();
        $this->assertSame('2025-02-05', $sch->next_due_date->toDateString());   // rolled a month from completion
        $this->assertSame('2025-01-05', $sch->last_performed_date->toDateString());
        $this->assertSame('maintenance_in', $asset->movements()->where('movement_type', 'maintenance_in')->first()?->movement_type);
    }

    public function test_complete_restores_to_in_use_when_still_assigned(): void
    {
        $asset = $this->makeAsset();
        $dept  = Department::create(['name' => 'Dept ' . uniqid()]);
        app(AssetAssignmentService::class)->assign($asset, ['assignable_type' => 'department', 'assignable_id' => $dept->id]);

        $m = $this->service()->logMaintenance($asset->fresh(), [
            'status' => 'in_progress', 'maintenance_type' => 'repair', 'problem_description' => 'screen',
        ]);
        $this->service()->completeMaintenance($m, ['cost' => 0]);

        $this->assertSame('in_use', $asset->fresh()->status);
    }

    public function test_cancel_restores_status(): void
    {
        $asset = $this->makeAsset();
        $m     = $this->service()->logMaintenance($asset, [
            'status' => 'in_progress', 'maintenance_type' => 'servicing', 'problem_description' => 'x',
        ]);

        $this->service()->cancelMaintenance($m);

        $this->assertSame('cancelled', $m->fresh()->status);
        $this->assertSame('in_store', $asset->fresh()->status);
    }

    public function test_cannot_send_locked_asset_for_maintenance(): void
    {
        $asset = $this->makeAsset(['status' => 'disposed']);

        $this->expectException(AssetException::class);
        $this->service()->logMaintenance($asset, [
            'status' => 'in_progress', 'maintenance_type' => 'repair', 'problem_description' => 'x',
        ]);
    }

    public function test_due_soon_scope_picks_up_overdue_schedules(): void
    {
        $asset = $this->makeAsset();
        $this->service()->createSchedule($asset, [
            'title' => 'Overdue', 'maintenance_type' => 'inspection',
            'frequency' => 'monthly', 'next_due_date' => Carbon::today()->subDays(5)->toDateString(),
            'reminder_days_before' => 7,
        ]);

        $this->assertTrue(
            AssetMaintenanceSchedule::dueSoon()->where('asset_id', $asset->id)->exists()
        );
    }
}
