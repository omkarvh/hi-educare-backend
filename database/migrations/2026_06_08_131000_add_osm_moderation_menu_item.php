<?php

declare(strict_types=1);

use App\Models\MasterMenuItem;
use App\Models\RoleMenuStructure;
use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Role;

/**
 * Adds the "OSM Moderation" sidebar item (route school.osm.moderation.index)
 * under the existing "Digital Evaluation (OSM)" group for school_admin only
 * (osm.moderate.manage is admin-only by default). Idempotent.
 */
return new class extends Migration
{
    public function up(): void
    {
        $item = MasterMenuItem::firstOrCreate(
            ['route' => 'school.osm.moderation.index'],
            [
                'name'       => 'OSM Moderation',
                'module_key' => 'digital_evaluation',
                'icon'       => 'fas fa-fw fa-balance-scale',
                'is_header'  => false,
            ]
        );

        $parent = MasterMenuItem::where('name', 'OSM Module')
            ->orWhere('name', 'Digital Evaluation (OSM)')
            ->first();
        if (!$parent) {
            return;
        }

        foreach (['school_admin'] as $roleName) {
            $role = Role::where('name', $roleName)->first();
            if (!$role) {
                continue;
            }

            $parentStructure = RoleMenuStructure::where('role_id', $role->id)
                ->where('master_menu_item_id', $parent->id)
                ->first();
            if (!$parentStructure) {
                continue;
            }

            RoleMenuStructure::firstOrCreate(
                [
                    'role_id'             => $role->id,
                    'master_menu_item_id' => $item->id,
                    'parent_id'           => $parentStructure->id,
                ],
                [
                    'order' => (int) RoleMenuStructure::where('role_id', $role->id)
                        ->where('parent_id', $parentStructure->id)->max('order') + 1,
                ]
            );
        }
    }

    public function down(): void
    {
        if ($item = MasterMenuItem::where('route', 'school.osm.moderation.index')->first()) {
            RoleMenuStructure::where('master_menu_item_id', $item->id)->delete();
            $item->delete();
        }
    }
};
