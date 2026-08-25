<?php

declare(strict_types=1);

use App\Models\MasterMenuItem;
use App\Models\RoleMenuStructure;
use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Role;

/**
 * Sidebar entry for Transport → Drivers.
 *
 * The sidebar is built from role_menu_structures, NOT from Spatie permissions —
 * granting transport.drivers.manage alone would leave the page reachable only by
 * typing the URL. Idempotent.
 */
return new class extends Migration
{
    public function up(): void
    {
        $item = MasterMenuItem::firstOrCreate(
            ['route' => 'school.transport.drivers.index'],
            ['name' => 'Drivers', 'icon' => 'fas fa-fw fa-id-card']
        );

        $parent = MasterMenuItem::where('name', 'Transport')->first();
        if (! $parent) {
            return;
        }

        // Every role that already has the Transport menu gets the child, so a
        // school with a custom "Transport Manager" role is not left without it.
        $parentStructures = RoleMenuStructure::where('master_menu_item_id', $parent->id)->get();

        foreach ($parentStructures as $parentStructure) {
            RoleMenuStructure::firstOrCreate(
                [
                    'role_id' => $parentStructure->role_id,
                    'master_menu_item_id' => $item->id,
                    'parent_id' => $parentStructure->id,
                ],
                ['order' => 5]
            );
        }

        // Fresh installs where the Transport parent exists but no role structure
        // references it yet.
        if ($parentStructures->isEmpty() && $admin = Role::where('name', 'school_admin')->first()) {
            $parentStructure = RoleMenuStructure::where('role_id', $admin->id)
                ->where('master_menu_item_id', $parent->id)
                ->first();

            if ($parentStructure) {
                RoleMenuStructure::firstOrCreate(
                    [
                        'role_id' => $admin->id,
                        'master_menu_item_id' => $item->id,
                        'parent_id' => $parentStructure->id,
                    ],
                    ['order' => 5]
                );
            }
        }
    }

    public function down(): void
    {
        $item = MasterMenuItem::where('route', 'school.transport.drivers.index')->first();

        if ($item) {
            RoleMenuStructure::where('master_menu_item_id', $item->id)->delete();
            $item->delete();
        }
    }
};
