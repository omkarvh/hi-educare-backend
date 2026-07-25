<?php

declare(strict_types=1);

use App\Models\MasterMenuItem;
use App\Models\RoleMenuStructure;
use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Role;

/**
 * Adds the "PTM Attendance & Remarks" sidebar item (route school.ptm.record.index)
 * under the existing "Parent Meetings (PTM)" group for school_admin and teacher.
 * Teachers reach the day-of recording screens here since they lack the scheduling
 * menu. Idempotent.
 */
return new class extends Migration
{
    public function up(): void
    {
        $item = MasterMenuItem::firstOrCreate(
            ['route' => 'school.ptm.record.index'],
            [
                'name'       => 'PTM Attendance & Remarks',
                'module_key' => 'ptm',
                'icon'       => 'fas fa-fw fa-clipboard-check',
                'is_header'  => false,
            ]
        );

        $parent = MasterMenuItem::where('name', 'Parent Meetings (PTM)')->first();
        if (!$parent) {
            return;
        }

        foreach (['school_admin', 'teacher'] as $roleName) {
            $role = Role::where('name', $roleName)->first();
            if (!$role) {
                continue;
            }

            $parentStructure = RoleMenuStructure::where('role_id', $role->id)
                ->where('master_menu_item_id', $parent->id)
                ->first();
            if (!$parentStructure) {
                continue;
            }

            RoleMenuStructure::firstOrCreate(
                [
                    'role_id'             => $role->id,
                    'master_menu_item_id' => $item->id,
                    'parent_id'           => $parentStructure->id,
                ],
                [
                    'order' => (int) RoleMenuStructure::where('role_id', $role->id)
                        ->where('parent_id', $parentStructure->id)->max('order') + 1,
                ]
            );
        }
    }

    public function down(): void
    {
        if ($item = MasterMenuItem::where('route', 'school.ptm.record.index')->first()) {
            RoleMenuStructure::where('master_menu_item_id', $item->id)->delete();
            $item->delete();
        }
    }
};
