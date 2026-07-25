<?php

declare(strict_types=1);

use App\Models\MasterMenuItem;
use App\Models\RoleMenuStructure;
use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Role;

/**
 * Lead Management (Phase 1) — sidebar group, positioned directly BELOW the
 * "Front Office" group under the MANAGEMENT header (per the product decision).
 * Children are module_key-gated so they only surface when `lead_management` is
 * enabled. Append-safe (firstOrCreate) — does not truncate the menu.
 */
return new class extends Migration
{
    private array $children = [
        'Lead Dashboard'        => ['route' => 'school.leads.dashboard', 'icon' => 'fas fa-fw fa-tachometer-alt'],
        'Lead Pipeline Board'   => ['route' => 'school.leads.board',     'icon' => 'fas fa-fw fa-columns'],
        'Lead Sources & Stages' => ['route' => 'school.leads.settings.index', 'icon' => 'fas fa-fw fa-sliders-h'],
    ];

    public function up(): void
    {
        // 1. Palette: parent group + children.
        $parent = MasterMenuItem::firstOrCreate(
            ['name' => 'Lead Management'],
            ['route' => null, 'module_key' => 'lead_management', 'icon' => 'fas fa-fw fa-funnel-dollar', 'is_header' => false]
        );

        $childItems = [];
        foreach ($this->children as $name => $def) {
            $childItems[$name] = MasterMenuItem::firstOrCreate(
                ['route' => $def['route']],
                ['name' => $name, 'module_key' => 'lead_management', 'icon' => $def['icon'], 'is_header' => false]
            );
        }

        $frontOffice = MasterMenuItem::where('name', 'Front Office')->first();
        $managementHeader = MasterMenuItem::where('name', 'MANAGEMENT')->where('is_header', true)->first();

        // 2. Attach under every role that has a menu structure (school_admin by default).
        $roleIds = RoleMenuStructure::query()->distinct()->pluck('role_id');

        foreach ($roleIds as $roleId) {
            // Resolve the MANAGEMENT header row for this role (top-level parent).
            $headerStructureId = null;
            if ($managementHeader) {
                $headerStructureId = optional(
                    RoleMenuStructure::where('role_id', $roleId)
                        ->where('master_menu_item_id', $managementHeader->id)
                        ->whereNull('parent_id')->first()
                )->id;
            }

            // Position: directly after this role's Front Office row (if present).
            $insertOrder = null;
            if ($frontOffice) {
                $foRow = RoleMenuStructure::where('role_id', $roleId)
                    ->where('master_menu_item_id', $frontOffice->id)
                    ->where(fn ($q) => $headerStructureId ? $q->where('parent_id', $headerStructureId) : $q->whereNull('parent_id'))
                    ->first();
                if ($foRow) {
                    $insertOrder = $foRow->order + 1;
                    // Bump siblings that sit after Front Office to make room.
                    RoleMenuStructure::where('role_id', $roleId)
                        ->where('parent_id', $foRow->parent_id)
                        ->where('order', '>=', $insertOrder)
                        ->increment('order');
                }
            }

            if ($insertOrder === null) {
                $insertOrder = (int) RoleMenuStructure::where('role_id', $roleId)
                    ->where('parent_id', $headerStructureId)->max('order') + 1;
            }

            $parentStructure = RoleMenuStructure::firstOrCreate(
                ['role_id' => $roleId, 'master_menu_item_id' => $parent->id, 'parent_id' => $headerStructureId],
                ['order' => $insertOrder]
            );

            $order = 1;
            foreach ($childItems as $childItem) {
                RoleMenuStructure::firstOrCreate(
                    ['role_id' => $roleId, 'master_menu_item_id' => $childItem->id, 'parent_id' => $parentStructure->id],
                    ['order' => $order++]
                );
            }
        }
    }

    public function down(): void
    {
        $itemIds = MasterMenuItem::where('module_key', 'lead_management')->pluck('id');
        RoleMenuStructure::whereIn('master_menu_item_id', $itemIds)->delete();
        MasterMenuItem::whereIn('id', $itemIds)->delete();
    }
};
