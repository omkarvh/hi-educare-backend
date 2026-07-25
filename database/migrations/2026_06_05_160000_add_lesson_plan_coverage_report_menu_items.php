<?php

declare(strict_types=1);

use App\Models\MasterMenuItem;
use App\Models\RoleMenuStructure;
use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Role;

/**
 * Phase 4 — seed the "Coverage" and "Reports" menu items under the existing
 * "Lesson Planner" group, for both admin and teacher (both roles hold
 * lesson_plan.coverage.manage + lesson_plan.report.view). Idempotent.
 */
return new class extends Migration
{
    private array $children = [
        'Lesson Plan Coverage' => 'school.lesson-plans.coverage.index',
        'Lesson Plan Reports'  => 'school.lesson-plans.reports.index',
    ];

    private array $childIcons = [
        'Lesson Plan Coverage' => 'fas fa-fw fa-clipboard-check',
        'Lesson Plan Reports'  => 'fas fa-fw fa-chart-line',
    ];

    private array $roles = ['school_admin', 'teacher'];

    public function up(): void
    {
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

        foreach ($this->roles as $roleName) {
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

            $order = (int) RoleMenuStructure::where('role_id', $role->id)
                ->where('parent_id', $parentStructure->id)->max('order');

            foreach ($childItems as $childItem) {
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
    }
};
