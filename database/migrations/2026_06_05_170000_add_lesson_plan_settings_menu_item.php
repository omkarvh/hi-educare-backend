<?php

declare(strict_types=1);

use App\Models\MasterMenuItem;
use App\Models\RoleMenuStructure;
use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Role;

/**
 * Phase 5 — seed the "Settings" menu item under the "Lesson Planner" group for
 * admins only (only school_admin holds lesson_plan.settings.manage). Idempotent.
 */
return new class extends Migration
{
    private string $childName = 'Lesson Planner Settings';
    private string $childRoute = 'school.lesson-plans.settings.index';

    public function up(): void
    {
        $parent = MasterMenuItem::firstOrCreate(
            ['name' => 'Lesson Planner'],
            ['route' => null, 'module_key' => 'lesson_plan', 'icon' => 'fas fa-fw fa-clipboard-list', 'is_header' => false]
        );

        $child = MasterMenuItem::firstOrCreate(
            ['route' => $this->childRoute],
            ['name' => $this->childName, 'module_key' => 'lesson_plan', 'icon' => 'fas fa-fw fa-cog', 'is_header' => false]
        );

        $role = Role::where('name', 'school_admin')->first();
        if (!$role) {
            return;
        }

        $parentStructure = RoleMenuStructure::where('role_id', $role->id)
            ->where('master_menu_item_id', $parent->id)
            ->first();
        if (!$parentStructure) {
            return;
        }

        $order = (int) RoleMenuStructure::where('role_id', $role->id)
            ->where('parent_id', $parentStructure->id)->max('order');

        RoleMenuStructure::firstOrCreate(
            [
                'role_id'             => $role->id,
                'master_menu_item_id' => $child->id,
                'parent_id'           => $parentStructure->id,
            ],
            ['order' => $order + 1]
        );
    }

    public function down(): void
    {
        $item = MasterMenuItem::where('route', $this->childRoute)->first();
        if ($item) {
            RoleMenuStructure::where('master_menu_item_id', $item->id)->delete();
            $item->delete();
        }
    }
};
