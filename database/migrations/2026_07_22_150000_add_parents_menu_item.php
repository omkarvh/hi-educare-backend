<?php

declare(strict_types=1);

use App\Models\MasterMenuItem;
use App\Models\RoleMenuStructure;
use App\Support\AdminMenuCache;
use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Role;

/**
 * Adds the "Parents & Guardians" list link (route school.parents.index) under
 * the existing "Student Information" group for school_admin, ordered right
 * after "Student List". Idempotent; mirrors add_assessment_list_menu_item.
 */
return new class extends Migration
{
    public function up(): void
    {
        $item = MasterMenuItem::firstOrCreate(
            ['route' => 'school.parents.index'],
            [
                'name'      => 'Parents & Guardians',
                'icon'      => 'fas fa-fw fa-user-friends',
                'is_header' => false,
            ]
        );

        $parent = MasterMenuItem::where('name', 'Student Information')->whereNull('route')->first();
        if (! $parent) {
            return;
        }

        // The child we want to sit right after.
        $studentList = MasterMenuItem::where('route', 'school.students.index')->first();

        // Parents management is an admin capability (permission:student.manage).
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

            // Order to insert at = right after Student List (fallback: end of group).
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

            // Bump later siblings to open a slot; migration runs once so this is safe.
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

        // Invalidate the cached sidebar payloads so the new item shows immediately.
        AdminMenuCache::bump();
    }

    public function down(): void
    {
        if ($item = MasterMenuItem::where('route', 'school.parents.index')->first()) {
            RoleMenuStructure::where('master_menu_item_id', $item->id)->delete();
            $item->delete();
        }

        AdminMenuCache::bump();
    }
};
