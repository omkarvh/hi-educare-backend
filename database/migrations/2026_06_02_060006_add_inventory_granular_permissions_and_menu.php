<?php

use App\Models\MasterMenuItem;
use App\Models\RoleMenuStructure;
use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    private array $newPermissions = [
        'inventory.dashboard.view',
        'inventory.items.manage',
        'inventory.stock.manage',
        'inventory.issues.manage',
        'inventory.suppliers.manage',
    ];

    public function up(): void
    {
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        // 1. Create the granular permissions.
        foreach ($this->newPermissions as $name) {
            Permission::firstOrCreate(['name' => $name]);
        }

        // 2. Backward compatibility: any role that already had the broad
        //    'inventory.manage' permission gets all the new granular ones.
        $legacy = Permission::where('name', 'inventory.manage')->first();
        if ($legacy) {
            foreach ($legacy->roles as $role) {
                $role->givePermissionTo($this->newPermissions);
            }
            // Users with a direct (non-role) assignment of inventory.manage.
            foreach ($legacy->users as $user) {
                $user->givePermissionTo($this->newPermissions);
            }
        }

        // 3. Ensure school_admin always has the full set.
        if ($admin = Role::where('name', 'school_admin')->first()) {
            $admin->givePermissionTo($this->newPermissions);
        }

        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        // 4. Add the "Inventory Dashboard" menu item and slot it in as the
        //    first child of the Inventory module group for every role that has it.
        $dashboardItem = MasterMenuItem::firstOrCreate(
            ['route' => 'school.inventory.dashboard'],
            [
                'name'       => 'Inventory Dashboard',
                'module_key' => 'inventory',
                'icon'       => 'fas fa-fw fa-tachometer-alt',
                'is_header'  => false,
            ]
        );

        $inventoryParent = MasterMenuItem::where('name', 'Inventory')->whereNull('route')->first()
            ?? MasterMenuItem::where('name', 'Inventory')->first();

        if ($inventoryParent) {
            $parentStructures = RoleMenuStructure::where('master_menu_item_id', $inventoryParent->id)->get();

            foreach ($parentStructures as $parentStructure) {
                $exists = RoleMenuStructure::where('role_id', $parentStructure->role_id)
                    ->where('master_menu_item_id', $dashboardItem->id)
                    ->where('parent_id', $parentStructure->id)
                    ->exists();

                if (!$exists) {
                    RoleMenuStructure::where('parent_id', $parentStructure->id)->increment('order');
                    RoleMenuStructure::create([
                        'role_id'             => $parentStructure->role_id,
                        'master_menu_item_id' => $dashboardItem->id,
                        'parent_id'           => $parentStructure->id,
                        'order'               => 1,
                    ]);
                }
            }
        }
    }

    public function down(): void
    {
        // Remove the dashboard menu item.
        if ($dashboardItem = MasterMenuItem::where('route', 'school.inventory.dashboard')->first()) {
            RoleMenuStructure::where('master_menu_item_id', $dashboardItem->id)->delete();
            $dashboardItem->delete();
        }

        // Remove the granular permissions.
        app()[PermissionRegistrar::class]->forgetCachedPermissions();
        Permission::whereIn('name', $this->newPermissions)->delete();
        app()[PermissionRegistrar::class]->forgetCachedPermissions();
    }
};
