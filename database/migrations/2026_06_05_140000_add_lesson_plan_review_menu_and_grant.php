<?php

declare(strict_types=1);

use App\Models\MasterMenuItem;
use App\Models\RoleMenuStructure;
use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Phase 2 — approval workflow wiring:
 *   1. Grant `lesson_plan.review` to the teacher role so HOD-teachers see the
 *      Review tab/menu. Actual access is scoped per-plan by `hod_id`, so a
 *      non-HOD teacher just gets an empty queue (and a 403 on any plan).
 *   2. Seed the "Review (HOD)" menu item for admin + teacher, and the
 *      "Approvals" item for admin only. Idempotent.
 */
return new class extends Migration
{
    private array $children = [
        'Lesson Plan Review'    => 'school.lesson-plans.review.index',
        'Lesson Plan Approvals' => 'school.lesson-plans.approvals.index',
    ];

    private array $childIcons = [
        'Lesson Plan Review'    => 'fas fa-fw fa-user-check',
        'Lesson Plan Approvals' => 'fas fa-fw fa-stamp',
    ];

    /** Which items each role gets under the existing "Lesson Planner" group. */
    private array $roleChildren = [
        'school_admin' => ['Lesson Plan Review', 'Lesson Plan Approvals'],
        'teacher'      => ['Lesson Plan Review'],
    ];

    public function up(): void
    {
        // 1. Permission grant.
        app()[PermissionRegistrar::class]->forgetCachedPermissions();
        if ($teacher = Role::where('name', 'teacher')->first()) {
            $teacher->givePermissionTo('lesson_plan.review');
        }
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        // 2. Palette items (under the Phase 1 "Lesson Planner" group).
        $parent = MasterMenuItem::firstOrCreate(
            ['name' => 'Lesson Planner'],
            ['route' => null, 'module_key' => 'lesson_plan', 'icon' => 'fas fa-fw fa-clipboard-list', 'is_header' => false]
        );

        $childItems = [];
        foreach ($this->children as $name => $route) {
            $childItems[$name] = MasterMenuItem::firstOrCreate(
                ['route' => $route],
                ['name' => $name, 'module_key' => 'lesson_plan', 'icon' => $this->childIcons[$name], 'is_header' => false]
            );
        }

        foreach ($this->roleChildren as $roleName => $childNames) {
            $role = Role::where('name', $roleName)->first();
            if (!$role) {
                continue;
            }

            // The group's structure row for this role (seeded in Phase 1).
            $parentStructure = RoleMenuStructure::where('role_id', $role->id)
                ->where('master_menu_item_id', $parent->id)
                ->first();
            if (!$parentStructure) {
                continue;
            }

            $order = (int) RoleMenuStructure::where('role_id', $role->id)
                ->where('parent_id', $parentStructure->id)->max('order');

            foreach ($childNames as $childName) {
                $childItem = $childItems[$childName] ?? null;
                if (!$childItem) {
                    continue;
                }
                RoleMenuStructure::firstOrCreate(
                    [
                        'role_id'             => $role->id,
                        'master_menu_item_id' => $childItem->id,
                        'parent_id'           => $parentStructure->id,
                    ],
                    ['order' => ++$order]
                );
            }
        }
    }

    public function down(): void
    {
        $itemIds = MasterMenuItem::whereIn('route', array_values($this->children))->pluck('id');
        RoleMenuStructure::whereIn('master_menu_item_id', $itemIds)->delete();
        MasterMenuItem::whereIn('id', $itemIds)->delete();

        app()[PermissionRegistrar::class]->forgetCachedPermissions();
        if ($teacher = Role::where('name', 'teacher')->first()) {
            $teacher->revokePermissionTo('lesson_plan.review');
        }
        app()[PermissionRegistrar::class]->forgetCachedPermissions();
    }
};
