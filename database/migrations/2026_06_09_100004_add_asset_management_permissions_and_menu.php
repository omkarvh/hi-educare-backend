<?php

use App\Models\MasterMenuItem;
use App\Models\RoleMenuStructure;
use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Asset Management — Phase 0 wiring for ALREADY-ONBOARDED schools.
 *
 * Fresh installs get these from PermissionSeeder + MasterMenuSeeder; this
 * migration backfills existing databases idempotently:
 *   1. creates the asset.* permissions,
 *   2. grants the full set to school_admin (and anyone holding the broad alias),
 *   3. builds the "Asset Management" sidebar group + items and slots it under
 *      the MODULES header for every role that already has that header.
 */
return new class extends Migration
{
    private array $permissions = [
        'asset.manage',            // broad/back-compat alias
        'asset.dashboard.view',
        'asset.assets.manage',
        'asset.assignments.manage',
        'asset.maintenance.manage',
        'asset.depreciation.manage',
        'asset.disposal.manage',
        'asset.disposal.approve',
        'asset.audit.manage',
        'asset.reports.view',
    ];

    /** Menu items delivered in Phase 1: [name, route, icon]. */
    private array $menuItems = [
        ['Asset Dashboard',  'school.assets.dashboard',        'fas fa-fw fa-tachometer-alt'],
        ['Asset Register',   'school.assets.assets.index',     'fas fa-fw fa-cubes'],
        ['Asset Categories', 'school.assets.categories.index', 'fas fa-fw fa-tags'],
    ];

    public function up(): void
    {
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        // 1. Permissions.
        foreach ($this->permissions as $name) {
            Permission::firstOrCreate(['name' => $name]);
        }

        // 2. Grant the full set to school_admin.
        if ($admin = Role::where('name', 'school_admin')->first()) {
            $admin->givePermissionTo($this->permissions);
        }

        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        // 3a. Create the group + child menu items (the palette).
        $group = MasterMenuItem::firstOrCreate(
            ['name' => 'Asset Management'],
            ['icon' => 'fas fa-fw fa-cubes', 'module_key' => 'asset_management', 'is_header' => false]
        );

        $childItems = [];
        foreach ($this->menuItems as [$name, $route, $icon]) {
            $childItems[] = MasterMenuItem::firstOrCreate(
                ['route' => $route],
                ['name' => $name, 'module_key' => 'asset_management', 'icon' => $icon, 'is_header' => false]
            );
        }

        // 3b. Slot the group under the MODULES header for each role that has it.
        $modulesHeader = MasterMenuItem::where('name', 'MODULES')->where('is_header', true)->first();
        if (!$modulesHeader) {
            return; // No standard menu structure present — nothing to attach to.
        }

        $headerStructures = RoleMenuStructure::where('master_menu_item_id', $modulesHeader->id)->get();

        foreach ($headerStructures as $headerStructure) {
            // Group node under the MODULES header (idempotent per role).
            $groupStructure = RoleMenuStructure::firstOrCreate(
                [
                    'role_id'             => $headerStructure->role_id,
                    'master_menu_item_id' => $group->id,
                    'parent_id'           => $headerStructure->id,
                ],
                ['order' => (int) RoleMenuStructure::where('parent_id', $headerStructure->id)->max('order') + 1]
            );

            // Child items under the group node.
            $order = 1;
            foreach ($childItems as $child) {
                RoleMenuStructure::firstOrCreate(
                    [
                        'role_id'             => $headerStructure->role_id,
                        'master_menu_item_id' => $child->id,
                        'parent_id'           => $groupStructure->id,
                    ],
                    ['order' => $order++]
                );
            }
        }
    }

    public function down(): void
    {
        // Remove menu structure + items.
        $names  = ['Asset Management', 'Asset Dashboard', 'Asset Register', 'Asset Categories'];
        $itemIds = MasterMenuItem::whereIn('name', $names)->pluck('id');
        RoleMenuStructure::whereIn('master_menu_item_id', $itemIds)->delete();
        MasterMenuItem::whereIn('id', $itemIds)->delete();

        // Remove permissions.
        app()[PermissionRegistrar::class]->forgetCachedPermissions();
        Permission::whereIn('name', $this->permissions)->delete();
        app()[PermissionRegistrar::class]->forgetCachedPermissions();
    }
};
