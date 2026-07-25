<?php

declare(strict_types=1);

use App\Models\MasterMenuItem;
use App\Models\RoleMenuStructure;
use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Role;

/**
 * Phase 1 — seed the "Lesson Planner" sidebar group now that its routes exist.
 * Admin and teacher both get Dashboard / Lesson Plans / Guide (later phases add
 * Review, Approvals, Coverage, Reports, Settings). Idempotent.
 */
return new class extends Migration
{
    private array $roleChildren = [
        'school_admin' => ['Lesson Planner Dashboard', 'Lesson Plans', 'Lesson Planner Guide'],
        'teacher'      => ['Lesson Planner Dashboard', 'Lesson Plans', 'Lesson Planner Guide'],
    ];

    public function up(): void
    {
        $parent = MasterMenuItem::firstOrCreate(
            ['name' => 'Lesson Planner'],
            ['route' => null, 'module_key' => 'lesson_plan', 'icon' => 'fas fa-fw fa-clipboard-list', 'is_header' => false]
        );

        $children = [
            'Lesson Planner Dashboard' => 'school.lesson-plans.dashboard',
            'Lesson Plans'             => 'school.lesson-plans.plans.index',
            'Lesson Planner Guide'     => 'school.lesson-plans.guide',
        ];
        $childIcons = [
            'Lesson Planner Dashboard' => 'fas fa-fw fa-tachometer-alt',
            'Lesson Plans'             => 'fas fa-fw fa-clipboard-list',
            'Lesson Planner Guide'     => 'fas fa-fw fa-book-open',
        ];
        $childItems = [];
        foreach ($children as $name => $route) {
            $childItems[$name] = MasterMenuItem::firstOrCreate(
                ['route' => $route],
                ['name' => $name, 'module_key' => 'lesson_plan', 'icon' => $childIcons[$name], 'is_header' => false]
            );
        }

        $managementHeader = MasterMenuItem::where('name', 'MANAGEMENT')->where('is_header', true)->first();

        foreach ($this->roleChildren as $roleName => $childNames) {
            $role = Role::where('name', $roleName)->first();
            if (!$role) {
                continue;
            }

            $headerStructureId = null;
            if ($managementHeader) {
                $headerStructureId = optional(
                    RoleMenuStructure::where('role_id', $role->id)
                        ->where('master_menu_item_id', $managementHeader->id)
                        ->whereNull('parent_id')
                        ->first()
                )->id;
            }

            $parentStructure = RoleMenuStructure::firstOrCreate(
                [
                    'role_id'             => $role->id,
                    'master_menu_item_id' => $parent->id,
                    'parent_id'           => $headerStructureId,
                ],
                [
                    'order' => (int) RoleMenuStructure::where('role_id', $role->id)
                        ->where('parent_id', $headerStructureId)->max('order') + 1,
                ]
            );

            $order = 1;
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
                    ['order' => $order]
                );
                $order++;
            }
        }
    }

    public function down(): void
    {
        $itemIds = MasterMenuItem::where('module_key', 'lesson_plan')->pluck('id');
        RoleMenuStructure::whereIn('master_menu_item_id', $itemIds)->delete();
        MasterMenuItem::whereIn('id', $itemIds)->delete();
    }
};
