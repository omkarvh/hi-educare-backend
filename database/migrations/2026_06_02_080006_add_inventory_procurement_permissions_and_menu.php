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
        'inventory.purchase.manage',
        'inventory.purchase.approve',
    ];

    public function up(): void
    {
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        foreach ($this->newPermissions as $name) {
            Permission::firstOrCreate(['name' => $name]);
        }

        // Backward compatibility: roles/users that already manage inventory get procurement too.
        if ($legacy = Permission::where('name', 'inventory.manage')->first()) {
            foreach ($legacy->roles as $role) {
                $role->givePermissionTo($this->newPermissions);
            }
            foreach ($legacy->users as $user) {
                $user->givePermissionTo($this->newPermissions);
            }
        }
        if ($admin = Role::where('name', 'school_admin')->first()) {
            $admin->givePermissionTo($this->newPermissions);
        }

        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        // Menu items under the Inventory group.
        $items = [
            ['route' => 'school.inventory.purchase-orders.index', 'name' => 'Purchase Orders', 'icon' => 'fas fa-fw fa-file-invoice'],
            ['route' => 'school.inventory.grns.index', 'name' => 'Goods Receipts', 'icon' => 'fas fa-fw fa-dolly'],
            ['route' => 'school.inventory.supplier-payments.index', 'name' => 'Supplier Payments', 'icon' => 'fas fa-fw fa-money-check-alt'],
        ];

        $created = [];
        foreach ($items as $def) {
            $created[] = MasterMenuItem::firstOrCreate(
                ['route' => $def['route']],
                ['name' => $def['name'], 'module_key' => 'inventory', 'icon' => $def['icon'], 'is_header' => false]
            );
        }

        $inventoryParent = MasterMenuItem::where('name', 'Inventory')->whereNull('route')->first()
            ?? MasterMenuItem::where('name', 'Inventory')->first();

        if ($inventoryParent) {
            $parentStructures = RoleMenuStructure::where('master_menu_item_id', $inventoryParent->id)->get();

            foreach ($parentStructures as $parentStructure) {
                $maxOrder = (int) RoleMenuStructure::where('parent_id', $parentStructure->id)->max('order');

                foreach ($created as $item) {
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
        foreach (['school.inventory.purchase-orders.index', 'school.inventory.grns.index', 'school.inventory.supplier-payments.index'] as $route) {
            if ($item = MasterMenuItem::where('route', $route)->first()) {
                RoleMenuStructure::where('master_menu_item_id', $item->id)->delete();
                $item->delete();
            }
        }

        app()[PermissionRegistrar::class]->forgetCachedPermissions();
        Permission::whereIn('name', $this->newPermissions)->delete();
        app()[PermissionRegistrar::class]->forgetCachedPermissions();
    }
};
