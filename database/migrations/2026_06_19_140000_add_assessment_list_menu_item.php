<?php

declare(strict_types=1);

use App\Models\MasterMenuItem;
use App\Models\RoleMenuStructure;
use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Role;

/**
 * P1: adds the "Assessments" list link (route school.assessment.assessments.index)
 * under the existing "Continuous Assessment" group for school_admin and teacher,
 * ordered just after the Dashboard child. Idempotent.
 */
return new class extends Migration
{
    public function up(): void
    {
        $item = MasterMenuItem::firstOrCreate(
            ['route' => 'school.assessment.assessments.index'],
            [
                'name'       => 'Assessments',
                'module_key' => 'assessment',
                'icon'       => 'fas fa-fw fa-list-ol',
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

            // Place it right after the Dashboard child (order 1) → order 2,
            // bumping any later children. firstOrCreate keeps it idempotent.
            RoleMenuStructure::where('role_id', $role->id)
                ->where('parent_id', $parentStructure->id)
                ->where('order', '>=', 2)
                ->increment('order');

            RoleMenuStructure::firstOrCreate(
                [
                    'role_id'             => $role->id,
                    'master_menu_item_id' => $item->id,
                    'parent_id'           => $parentStructure->id,
                ],
                ['order' => 2]
            );
        }
    }

    public function down(): void
    {
        if ($item = MasterMenuItem::where('route', 'school.assessment.assessments.index')->first()) {
            RoleMenuStructure::where('master_menu_item_id', $item->id)->delete();
            $item->delete();
        }
    }
};
