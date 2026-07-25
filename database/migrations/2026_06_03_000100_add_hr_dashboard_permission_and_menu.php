<?php

use App\Models\MasterMenuItem;
use App\Models\RoleMenuStructure;
use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    private string $permission = 'hr.dashboard.view';

    public function up(): void
    {
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        // 1. Create the permission.
        Permission::firstOrCreate(['name' => $this->permission]);

        // 2. Backfill: any role that can already view/manage staff should see the dashboard.
        $existing = Permission::whereIn('name', ['hr.staff.view', 'hr.staff.manage'])->get();
        foreach ($existing as $perm) {
            foreach ($perm->roles as $role) {
                $role->givePermissionTo($this->permission);
            }
            foreach ($perm->users as $user) {
                $user->givePermissionTo($this->permission);
            }
        }

        // 3. Ensure school_admin always has it.
        if ($admin = Role::where('name', 'school_admin')->first()) {
            $admin->givePermissionTo($this->permission);
        }

        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        // 4. Add the "HR Dashboard" menu item as the first child of the
        //    "Human Resource" module group for every role that has it.
        $dashboardItem = MasterMenuItem::firstOrCreate(
            ['route' => 'school.hr-dashboard.index'],
            [
                'name'       => 'HR Dashboard',
                'module_key' => 'hr',
                'icon'       => 'fas fa-fw fa-tachometer-alt',
                'is_header'  => false,
            ]
        );

        $hrParent = MasterMenuItem::where('name', 'Human Resource')->whereNull('route')->first()
            ?? MasterMenuItem::where('name', 'Human Resource')->first();

        if ($hrParent) {
            $parentStructures = RoleMenuStructure::where('master_menu_item_id', $hrParent->id)->get();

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
        if ($dashboardItem = MasterMenuItem::where('route', 'school.hr-dashboard.index')->first()) {
            RoleMenuStructure::where('master_menu_item_id', $dashboardItem->id)->delete();
            $dashboardItem->delete();
        }

        app()[PermissionRegistrar::class]->forgetCachedPermissions();
        Permission::where('name', $this->permission)->delete();
        app()[PermissionRegistrar::class]->forgetCachedPermissions();
    }
};
