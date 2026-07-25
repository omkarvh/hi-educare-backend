<?php

declare(strict_types=1);

use App\Models\MasterMenuItem;
use App\Models\RoleMenuStructure;
use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Role;

/**
 * P4: adds the "Assessment Reports" link (route school.assessment.reports.index)
 * under the "Continuous Assessment" group for school_admin and teacher,
 * appended after the existing children. Idempotent.
 */
return new class extends Migration
{
    public function up(): void
    {
        $item = MasterMenuItem::firstOrCreate(
            ['route' => 'school.assessment.reports.index'],
            [
                'name'       => 'Assessment Reports',
                'module_key' => 'assessment',
                'icon'       => 'fas fa-fw fa-chart-line',
                'is_header'  => false,
            ]
        );

        $parent = MasterMenuItem::where('name', 'Continuous Assessment')->whereNull('route')->first();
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
        if ($item = MasterMenuItem::where('route', 'school.assessment.reports.index')->first()) {
            RoleMenuStructure::where('master_menu_item_id', $item->id)->delete();
            $item->delete();
        }
    }
};
