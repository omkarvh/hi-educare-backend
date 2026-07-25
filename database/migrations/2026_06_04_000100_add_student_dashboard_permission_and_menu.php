<?php

declare(strict_types=1);

use App\Models\MasterMenuItem;
use App\Models\RoleMenuStructure;
use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    private string $permission = 'student.dashboard.view';

    public function up(): void
    {
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        // 1. Create the permission.
        Permission::firstOrCreate(['name' => $this->permission]);

        // 2. Backfill: any role that can already view/manage students should see the dashboard.
        $existing = Permission::whereIn('name', ['student.manage'])->get();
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

        // 4. Add the "Student Dashboard" menu item as the first child of the
        //    "Student Information" module group for every role that has it.
        $dashboardItem = MasterMenuItem::firstOrCreate(
            ['route' => 'school.student-dashboard.index'],
            [
                'name'       => 'Student Dashboard',
                'module_key' => 'student_info',
                'icon'       => 'fas fa-fw fa-tachometer-alt',
                'is_header'  => false,
            ]
        );

        $studentParent = MasterMenuItem::where('name', 'Student Information')->whereNull('route')->first()
            ?? MasterMenuItem::where('name', 'Student Information')->first();

        if ($studentParent) {
            $parentStructures = RoleMenuStructure::where('master_menu_item_id', $studentParent->id)->get();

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
        if ($dashboardItem = MasterMenuItem::where('route', 'school.student-dashboard.index')->first()) {
            RoleMenuStructure::where('master_menu_item_id', $dashboardItem->id)->delete();
            $dashboardItem->delete();
        }

        app()[PermissionRegistrar::class]->forgetCachedPermissions();
        Permission::where('name', $this->permission)->delete();
        app()[PermissionRegistrar::class]->forgetCachedPermissions();
    }
};
