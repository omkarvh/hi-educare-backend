<?php

use App\Models\MasterMenuItem;
use App\Models\RoleMenuStructure;
use Illuminate\Database\Migrations\Migration;

/**
 * Phase 3 — adds the "Asset Depreciation" sidebar item under the existing
 * "Asset Management" group for already-onboarded schools. The
 * asset.depreciation.manage permission was already created in Phase 0.
 */
return new class extends Migration
{
    public function up(): void
    {
        $group = MasterMenuItem::where('name', 'Asset Management')->first();
        if (! $group) {
            return;
        }

        $item = MasterMenuItem::firstOrCreate(
            ['route' => 'school.assets.depreciation.index'],
            ['name' => 'Asset Depreciation', 'module_key' => 'asset_management', 'icon' => 'fas fa-fw fa-chart-line', 'is_header' => false]
        );

        foreach (RoleMenuStructure::where('master_menu_item_id', $group->id)->get() as $groupStructure) {
            RoleMenuStructure::firstOrCreate(
                [
                    'role_id'             => $groupStructure->role_id,
                    'master_menu_item_id' => $item->id,
                    'parent_id'           => $groupStructure->id,
                ],
                ['order' => (int) RoleMenuStructure::where('parent_id', $groupStructure->id)->max('order') + 1]
            );
        }
    }

    public function down(): void
    {
        if ($item = MasterMenuItem::where('route', 'school.assets.depreciation.index')->first()) {
            RoleMenuStructure::where('master_menu_item_id', $item->id)->delete();
            $item->delete();
        }
    }
};
