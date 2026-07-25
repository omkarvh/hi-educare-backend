<?php

declare(strict_types=1);

use App\Models\MasterMenuItem;
use App\Models\RoleMenuStructure;
use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Role;

/**
 * Adds "PTM Follow-ups" and "PTM Reports" sidebar items under the existing
 * "Parent Meetings (PTM)" group for school_admin and teacher. Idempotent.
 */
return new class extends Migration
{
    private array $items = [
        'school.ptm.followups.index' => ['name' => 'PTM Follow-ups', 'icon' => 'fas fa-fw fa-tasks'],
        'school.ptm.reports.index'   => ['name' => 'PTM Reports', 'icon' => 'fas fa-fw fa-chart-bar'],
    ];

    public function up(): void
    {
        $parent = MasterMenuItem::where('name', 'Parent Meetings (PTM)')->first();

        foreach ($this->items as $route => $meta) {
            $item = MasterMenuItem::firstOrCreate(
                ['route' => $route],
                ['name' => $meta['name'], 'module_key' => 'ptm', 'icon' => $meta['icon'], 'is_header' => false]
            );

            if (!$parent) {
                continue;
            }

            foreach (['school_admin', 'teacher'] as $roleName) {
                $role = Role::where('name', $roleName)->first();
                if (!$role) {
                    continue;
                }
                $parentStructure = RoleMenuStructure::where('role_id', $role->id)
                    ->where('master_menu_item_id', $parent->id)->first();
                if (!$parentStructure) {
                    continue;
                }
                RoleMenuStructure::firstOrCreate(
                    ['role_id' => $role->id, 'master_menu_item_id' => $item->id, 'parent_id' => $parentStructure->id],
                    ['order' => (int) RoleMenuStructure::where('role_id', $role->id)->where('parent_id', $parentStructure->id)->max('order') + 1]
                );
            }
        }
    }

    public function down(): void
    {
        $ids = MasterMenuItem::whereIn('route', array_keys($this->items))->pluck('id');
        RoleMenuStructure::whereIn('master_menu_item_id', $ids)->delete();
        MasterMenuItem::whereIn('id', $ids)->delete();
    }
};
