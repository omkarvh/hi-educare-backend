<?php

declare(strict_types=1);

use App\Models\MasterMenuItem;
use App\Models\RoleMenuStructure;
use App\Support\AdminMenuCache;
use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Adds the "Search by Photo" capability + sidebar link under Student Information.
 *
 * Biometric 1:N search over all students is sensitive, so the permission is
 * granted to school_admin plus any role/user that already holds student.manage
 * (i.e. front-office staff who manage students) — deliberately NOT teachers.
 * Idempotent; mirrors add_parents_menu_item + add_student_dashboard_permission.
 */
return new class extends Migration
{
    private string $permission = 'students.face_search';

    public function up(): void
    {
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        // 1. Create the permission.
        Permission::firstOrCreate(['name' => $this->permission]);

        // 2. Backfill: roles/users that already manage students get photo search.
        if ($manage = Permission::where('name', 'student.manage')->first()) {
            foreach ($manage->roles as $role) {
                $role->givePermissionTo($this->permission);
            }
            foreach ($manage->users as $user) {
                $user->givePermissionTo($this->permission);
            }
        }

        // 3. Ensure school_admin always has it.
        if ($admin = Role::where('name', 'school_admin')->first()) {
            $admin->givePermissionTo($this->permission);
        }

        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        // 4. Add the "Search by Photo" menu item right after "Student List".
        $item = MasterMenuItem::firstOrCreate(
            ['route' => 'school.students.face-search.index'],
            [
                'name'       => 'Search by Photo',
                'module_key' => 'student_info',
                'icon'       => 'fas fa-fw fa-camera-retro',
                'is_header'  => false,
            ]
        );

        $parent = MasterMenuItem::where('name', 'Student Information')->whereNull('route')->first()
            ?? MasterMenuItem::where('name', 'Student Information')->first();
        if (! $parent) {
            AdminMenuCache::bump();
            return;
        }

        $studentList = MasterMenuItem::where('route', 'school.students.index')->first();

        foreach (['school_admin'] as $roleName) {
            $role = Role::where('name', $roleName)->first();
            if (! $role) {
                continue;
            }

            $parentStructure = RoleMenuStructure::where('role_id', $role->id)
                ->where('master_menu_item_id', $parent->id)
                ->first();
            if (! $parentStructure) {
                continue;
            }

            // Insert right after Student List (fallback: end of the group).
            $afterOrder = 0;
            if ($studentList) {
                $studentListStructure = RoleMenuStructure::where('role_id', $role->id)
                    ->where('parent_id', $parentStructure->id)
                    ->where('master_menu_item_id', $studentList->id)
                    ->first();
                $afterOrder = $studentListStructure->order ?? 0;
            }
            if ($afterOrder === 0) {
                $afterOrder = (int) RoleMenuStructure::where('role_id', $role->id)
                    ->where('parent_id', $parentStructure->id)
                    ->max('order');
            }

            RoleMenuStructure::where('role_id', $role->id)
                ->where('parent_id', $parentStructure->id)
                ->where('order', '>', $afterOrder)
                ->increment('order');

            RoleMenuStructure::firstOrCreate(
                [
                    'role_id'             => $role->id,
                    'master_menu_item_id' => $item->id,
                    'parent_id'           => $parentStructure->id,
                ],
                ['order' => $afterOrder + 1]
            );
        }

        AdminMenuCache::bump();
    }

    public function down(): void
    {
        if ($item = MasterMenuItem::where('route', 'school.students.face-search.index')->first()) {
            RoleMenuStructure::where('master_menu_item_id', $item->id)->delete();
            $item->delete();
        }

        app()[PermissionRegistrar::class]->forgetCachedPermissions();
        Permission::where('name', $this->permission)->delete();
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        AdminMenuCache::bump();
    }
};
