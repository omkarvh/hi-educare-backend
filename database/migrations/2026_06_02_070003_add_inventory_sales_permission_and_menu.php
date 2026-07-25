<?php

use App\Models\MasterMenuItem;
use App\Models\RoleMenuStructure;
use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    public function up(): void
    {
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        Permission::firstOrCreate(['name' => 'inventory.sales.manage']);

        // Backward compatibility: roles/users that already manage inventory get sales too.
        if ($legacy = Permission::where('name', 'inventory.manage')->first()) {
            foreach ($legacy->roles as $role) {
                $role->givePermissionTo('inventory.sales.manage');
            }
            foreach ($legacy->users as $user) {
                $user->givePermissionTo('inventory.sales.manage');
            }
        }
        if ($admin = Role::where('name', 'school_admin')->first()) {
            $admin->givePermissionTo('inventory.sales.manage');
        }

        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        // Add the "Point of Sale" menu item under the Inventory group.
        $posItem = MasterMenuItem::firstOrCreate(
            ['route' => 'school.inventory.sales.create'],
            [
                'name'       => 'Point of Sale',
                'module_key' => 'inventory',
                'icon'       => 'fas fa-fw fa-cash-register',
                'is_header'  => false,
            ]
        );
        $salesListItem = MasterMenuItem::firstOrCreate(
            ['route' => 'school.inventory.sales.index'],
            [
                'name'       => 'Sales History',
                'module_key' => 'inventory',
                'icon'       => 'fas fa-fw fa-receipt',
                'is_header'  => false,
            ]
        );

        $inventoryParent = MasterMenuItem::where('name', 'Inventory')->whereNull('route')->first()
            ?? MasterMenuItem::where('name', 'Inventory')->first();

        if ($inventoryParent) {
            $parentStructures = RoleMenuStructure::where('master_menu_item_id', $inventoryParent->id)->get();

            foreach ($parentStructures as $parentStructure) {
                $maxOrder = (int) RoleMenuStructure::where('parent_id', $parentStructure->id)->max('order');

                foreach ([$posItem, $salesListItem] as $item) {
                    $exists = RoleMenuStructure::where('role_id', $parentStructure->role_id)
                        ->where('master_menu_item_id', $item->id)
                        ->where('parent_id', $parentStructure->id)
                        ->exists();

                    if (!$exists) {
                        RoleMenuStructure::create([
                            'role_id'             => $parentStructure->role_id,
                            'master_menu_item_id' => $item->id,
                            'parent_id'           => $parentStructure->id,
                            'order'               => ++$maxOrder,
                        ]);
                    }
                }
            }
        }
    }

    public function down(): void
    {
        foreach (['school.inventory.sales.create', 'school.inventory.sales.index'] as $route) {
            if ($item = MasterMenuItem::where('route', $route)->first()) {
                RoleMenuStructure::where('master_menu_item_id', $item->id)->delete();
                $item->delete();
            }
        }

        app()[PermissionRegistrar::class]->forgetCachedPermissions();
        Permission::where('name', 'inventory.sales.manage')->delete();
        app()[PermissionRegistrar::class]->forgetCachedPermissions();
    }
};
