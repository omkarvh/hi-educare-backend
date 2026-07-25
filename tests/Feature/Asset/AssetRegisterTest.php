<?php

namespace Tests\Feature\Asset;

use App\Http\Controllers\School\Asset\AssetCategoryController;
use App\Http\Controllers\School\Asset\AssetController;
use App\Models\Asset;
use App\Models\AssetCategory;
use App\Services\Asset\AssetTagService;

class AssetRegisterTest extends AssetTestCase
{
    public function test_store_auto_generates_tag_and_logs_registered_movement(): void
    {
        $cat = $this->makeCategory();

        app(AssetController::class)->store($this->req([
            'name'                => 'Projector X',
            'asset_category_id'   => $cat->id,
            'quantity'            => 1,
            'status'              => 'in_store',
            'condition'           => 'new',
            'depreciation_method' => 'none',
            'purchase_cost'       => 25000,
            'location'            => 'AV Room',
        ]));

        $asset = Asset::where('name', 'Projector X')->where('school_id', $this->school->id)->first();
        $this->assertNotNull($asset);
        $this->assertMatchesRegularExpression('/^AST-\d{5}$/', $asset->asset_tag);
        $this->assertSame($this->school->id, $asset->school_id);

        // A 'registered' movement is seeded on creation.
        $this->assertSame('registered', $asset->movements()->first()->movement_type);
        $this->assertSame('AV Room', $asset->movements()->first()->to_location);
    }

    public function test_tag_generation_avoids_collision(): void
    {
        // Create $b WITHOUT its natural tag (placeholder), so we can occupy that tag.
        $b = Asset::create([
            'name' => 'Pending', 'asset_tag' => 'TMP-' . uniqid(), 'quantity' => 1,
            'status' => 'in_store', 'condition' => 'good', 'depreciation_method' => 'none', 'purchase_cost' => 0,
        ]);
        $base = 'AST-' . str_pad((string) $b->id, 5, '0', STR_PAD_LEFT);

        // Occupy $b's natural tag with another asset, forcing a suffix.
        Asset::create([
            'name' => 'Occupier', 'asset_tag' => $base, 'quantity' => 1,
            'status' => 'in_store', 'condition' => 'good', 'depreciation_method' => 'none', 'purchase_cost' => 0,
        ]);

        $this->assertSame($base . '-1', app(AssetTagService::class)->generate($b));
    }

    public function test_category_inherits_depreciation_defaults(): void
    {
        $cat = $this->makeCategory([
            'default_depreciation_method' => 'straight_line',
            'default_useful_life_months'  => 60,
            'default_salvage_value_pct'   => 10,
        ]);

        app(AssetController::class)->store($this->req([
            'name' => 'Inherits', 'asset_category_id' => $cat->id, 'quantity' => 1,
            'status' => 'in_store', 'condition' => 'new', 'depreciation_method' => 'none',
            'purchase_cost' => 10000, 'purchase_date' => '2025-01-01',
        ]));

        $asset = Asset::where('name', 'Inherits')->first();
        $this->assertSame('straight_line', $asset->depreciation_method);
        $this->assertSame(60, $asset->useful_life_months);
        $this->assertEqualsWithDelta(1000.00, (float) $asset->salvage_value, 0.01); // 10% of 10000
    }

    public function test_category_delete_is_blocked_when_assets_exist(): void
    {
        $cat = $this->makeCategory();
        $this->makeAsset(['asset_category_id' => $cat->id]);

        app(AssetCategoryController::class)->destroy($cat);

        $this->assertDatabaseHas('asset_categories', ['id' => $cat->id]);
    }

    public function test_locked_asset_cannot_be_deleted_but_normal_is_soft_deleted(): void
    {
        $disposed = $this->makeAsset(['status' => 'disposed']);
        app(AssetController::class)->destroy($disposed);
        $this->assertDatabaseHas('assets', ['id' => $disposed->id, 'deleted_at' => null]);

        $normal = $this->makeAsset();
        app(AssetController::class)->destroy($normal);
        $this->assertSoftDeleted('assets', ['id' => $normal->id]);
    }

    public function test_tenant_isolation_hides_other_schools_assets(): void
    {
        $mine = $this->makeAsset(['name' => 'Mine']);

        [, $otherUser] = $this->makeOtherSchoolUser();
        $this->actingAs($otherUser);

        // The global SchoolScope must hide my asset from the other tenant.
        $this->assertNull(Asset::find($mine->id));
        $this->assertSame(0, Asset::where('name', 'Mine')->count());
    }
}
