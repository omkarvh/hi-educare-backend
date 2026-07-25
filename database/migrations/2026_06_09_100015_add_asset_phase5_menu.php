<?php

use App\Models\MasterMenuItem;
use App\Models\RoleMenuStructure;
use Illuminate\Database\Migrations\Migration;

/**
 * Phase 5 — adds the "Asset Disposals", "Asset Audits" and "Asset Reports"
 * sidebar items under the "Asset Management" group for already-onboarded
 * schools. The matching permissions were created in Phase 0.
 */
return new class extends Migration
{
    private array $items = [
        ['Asset Disposals', 'school.assets.disposals.index', 'fas fa-fw fa-recycle'],
        ['Asset Audits',    'school.assets.audits.index',    'fas fa-fw fa-clipboard-check'],
        ['Asset Reports',   'school.assets.reports.index',   'fas fa-fw fa-chart-bar'],
    ];

    public function up(): void
    {
        $group = MasterMenuItem::where('name', 'Asset Management')->first();
        if (! $group) {
            return;
        }

        $created = [];
        foreach ($this->items as [$name, $route, $icon]) {
            $created[] = MasterMenuItem::firstOrCreate(
                ['route' => $route],
                ['name' => $name, 'module_key' => 'asset_management', 'icon' => $icon, 'is_header' => false]
            );
        }

        foreach (RoleMenuStructure::where('master_menu_item_id', $group->id)->get() as $groupStructure) {
            foreach ($created as $item) {
                RoleMenuStructure::firstOrCreate(
                    [
                        'role_id'             => $groupStructure->role_id,
                        'master_menu_item_id' => $item->id,
                        'parent_id'           => $groupStructure->id,
                    ],
                    ['order' => (int) RoleMenuStructure::where('parent_id', $groupStructure->id)->max('order') + 1]
                );
            }
        }
    }

    public function down(): void
    {
        $routes = array_column($this->items, 1);
        $ids = MasterMenuItem::whereIn('route', $routes)->pluck('id');
        RoleMenuStructure::whereIn('master_menu_item_id', $ids)->delete();
        MasterMenuItem::whereIn('id', $ids)->delete();
    }
};
