<?php

namespace Tests\Feature\Asset;

use App\Models\Department;
use App\Services\Asset\AssetAssignmentService;
use App\Services\Asset\AssetException;

class AssetAssignmentTest extends AssetTestCase
{
    private function service(): AssetAssignmentService
    {
        return app(AssetAssignmentService::class);
    }

    public function test_assign_marks_in_use_and_logs_movement(): void
    {
        $asset = $this->makeAsset();
        $dept  = Department::create(['name' => 'Science ' . uniqid()]);

        $assignment = $this->service()->assign($asset, [
            'assignable_type' => 'department', 'assignable_id' => $dept->id, 'remarks' => 'lab use',
        ]);

        $this->assertSame('in_use', $asset->fresh()->status);
        $this->assertSame('active', $assignment->status);
        $this->assertSame($dept->name, $assignment->assignee_name);
        $this->assertSame('assigned', $asset->movements()->first()->movement_type);
    }

    public function test_double_assign_is_blocked(): void
    {
        $asset = $this->makeAsset();
        $dept  = Department::create(['name' => 'Dept ' . uniqid()]);
        $this->service()->assign($asset, ['assignable_type' => 'department', 'assignable_id' => $dept->id]);

        $this->expectException(AssetException::class);
        $this->service()->assign($asset->fresh(), ['assignable_type' => 'department', 'assignable_id' => $dept->id]);
    }

    public function test_return_restores_in_store_and_condition(): void
    {
        $asset = $this->makeAsset(['condition' => 'good']);
        $dept  = Department::create(['name' => 'Dept ' . uniqid()]);
        $a     = $this->service()->assign($asset, ['assignable_type' => 'department', 'assignable_id' => $dept->id]);

        $this->service()->returnAsset($a, ['condition_on_return' => 'fair']);

        $asset->refresh();
        $this->assertSame('in_store', $asset->status);
        $this->assertSame('fair', $asset->condition);
        $this->assertSame('returned', $a->fresh()->status);
    }

    public function test_transfer_closes_prior_and_opens_new(): void
    {
        $asset = $this->makeAsset();
        $d1    = Department::create(['name' => 'D1 ' . uniqid()]);
        $d2    = Department::create(['name' => 'D2 ' . uniqid()]);
        $first = $this->service()->assign($asset, ['assignable_type' => 'department', 'assignable_id' => $d1->id]);

        $new = $this->service()->transfer($first, ['assignable_type' => 'department', 'assignable_id' => $d2->id]);

        $this->assertSame('transferred', $first->fresh()->status);
        $this->assertSame('active', $new->status);
        $this->assertSame($d2->name, $new->assignee_name);
        $this->assertSame('in_use', $asset->fresh()->status); // never left custody
    }

    public function test_cannot_assign_locked_asset(): void
    {
        $asset = $this->makeAsset(['status' => 'disposed']);
        $dept  = Department::create(['name' => 'Dept ' . uniqid()]);

        $this->expectException(AssetException::class);
        $this->service()->assign($asset, ['assignable_type' => 'department', 'assignable_id' => $dept->id]);
    }

    public function test_cannot_assign_to_other_schools_target(): void
    {
        [, $otherUser] = $this->makeOtherSchoolUser();
        $this->actingAs($otherUser);
        $foreignDept = Department::create(['name' => 'Foreign']);

        $this->actingAs($this->user);
        $asset = $this->makeAsset();

        $this->expectException(AssetException::class); // resolveTarget can't see another tenant's dept
        $this->service()->assign($asset, ['assignable_type' => 'department', 'assignable_id' => $foreignDept->id]);
    }
}
