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
        'study.classwork.manage',
    ];

    public function up(): void
    {
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        // 1. Create permissions
        foreach ($this->newPermissions as $name) {
            Permission::firstOrCreate(['name' => $name]);
        }

        // 2. Assign to admin role
        if ($admin = Role::where('name', 'school_admin')->first()) {
            $admin->givePermissionTo($this->newPermissions);
        }

        // 3. Create the Master Menu Item
        $menuItem = MasterMenuItem::firstOrCreate(
            ['route' => 'school.study-center.classwork.index'],
            [
                'name' => 'Classwork & Logbook',
                'icon' => 'fas fa-fw fa-book-open',
                'module_key' => 'study_center',
                'is_header' => false,
            ]
        );

        // 4. Link it under "Study Center" in the sidebar for admin
        if ($admin) {
            $parentMenu = MasterMenuItem::where('name', 'Study Center')->where('is_header', false)->first();
            if ($parentMenu) {
                $parentStructure = RoleMenuStructure::where('role_id', $admin->id)
                    ->where('master_menu_item_id', $parentMenu->id)
                    ->first();

                if ($parentStructure) {
                    // Place it after Dashboard (order 1), so we set order = 2
                    RoleMenuStructure::firstOrCreate(
                        [
                            'role_id' => $admin->id,
                            'master_menu_item_id' => $menuItem->id,
                        ],
                        [
                            'parent_id' => $parentStructure->id,
                            'order' => 2,
                        ]
                    );
                }
            }
        }
    }

    public function down(): void
    {
        $menuItem = MasterMenuItem::where('route', 'school.study-center.classwork.index')->first();
        if ($menuItem) {
            RoleMenuStructure::where('master_menu_item_id', $menuItem->id)->delete();
            $menuItem->delete();
        }

        app()[PermissionRegistrar::class]->forgetCachedPermissions();
        Permission::whereIn('name', $this->newPermissions)->delete();
        app()[PermissionRegistrar::class]->forgetCachedPermissions();
    }
};
