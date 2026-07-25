<?php

use App\Models\MasterMenuItem;
use App\Models\RoleMenuStructure;
use Illuminate\Database\Migrations\Migration;

/**
 * Phase 4 — adds the "Asset Maintenance" sidebar item under the existing
 * "Asset Management" group for already-onboarded schools. The
 * asset.maintenance.manage permission was already created in Phase 0.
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
            ['route' => 'school.assets.maintenance.index'],
            ['name' => 'Asset Maintenance', 'module_key' => 'asset_management', 'icon' => 'fas fa-fw fa-tools', 'is_header' => false]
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
        if ($item = MasterMenuItem::where('route', 'school.assets.maintenance.index')->first()) {
            RoleMenuStructure::where('master_menu_item_id', $item->id)->delete();
            $item->delete();
        }
    }
};
