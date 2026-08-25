<?php

declare(strict_types=1);

use App\Models\MasterMenuItem;
use App\Models\RoleMenuStructure;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * ID Cards module, step 2 — the front door.
 *
 * Printing student and staff cards has always worked; it was reachable only via
 * Certificates → "Generate Document" (with Layout = ID Card Grid) and via the
 * last item of the HR submenu. Nobody scanning a sidebar for "ID Card" found
 * either. This adds the group they are looking for.
 *
 * Attached only to roles that already had one of the legacy entry points, so a
 * teacher's menu does not sprout a section they cannot open. Append-safe
 * (firstOrCreate) — never truncates the menu.
 *
 * Also renames "Generate Document" to "Certificates & Documents", which is what
 * config/modules.php has called that module all along.
 */
return new class extends Migration
{
    /** Each child carries the permission its route is gated by. */
    private array $children = [
        'Student ID Cards' => ['route' => 'school.id-cards.students', 'icon' => 'fas fa-fw fa-user-graduate', 'permission' => 'certificates.generate.manage'],
        'Staff ID Cards'   => ['route' => 'school.id-cards.staff',    'icon' => 'fas fa-fw fa-id-badge',      'permission' => 'hr.staff.manage'],
        'Card Designs'     => ['route' => 'school.id-cards.designs',  'icon' => 'fas fa-fw fa-palette',       'permission' => 'certificates.template.manage'],
    ];

    public function up(): void
    {
        // 1. Palette: the group and its children.
        $parent = MasterMenuItem::firstOrCreate(
            ['name' => 'ID Cards'],
            ['route' => null, 'module_key' => 'id_cards', 'icon' => 'fas fa-fw fa-id-card', 'is_header' => false]
        );

        $childItems = [];
        foreach ($this->children as $name => $def) {
            $childItems[$name] = MasterMenuItem::firstOrCreate(
                ['route' => $def['route']],
                ['name' => $name, 'module_key' => 'id_cards', 'icon' => $def['icon'], 'is_header' => false]
            );
        }

        // 2. Which roles get it: those that already had a way in.
        $legacyItemIds = MasterMenuItem::whereIn('route', [
            'school.generate-document.index',
            'school.staff-id-card.index',
        ])->pluck('id');

        $roleIds = RoleMenuStructure::whereIn('master_menu_item_id', $legacyItemIds)
            ->distinct()->pluck('role_id');

        if ($roleIds->isEmpty()) {
            $adminRoleId = \Spatie\Permission\Models\Role::where('name', 'school_admin')->value('id');
            $roleIds = collect($adminRoleId ? [$adminRoleId] : []);
        }

        // 3. Attach under the MODULES header where the role has one, else top level.
        $modulesHeader = MasterMenuItem::where('name', 'MODULES')->where('is_header', true)->first();

        foreach ($roleIds as $roleId) {
            // Only the children this role can actually open. The sidebar is not
            // permission-filtered at render time, so an ungated child would be a
            // menu entry that answers with a 403 — worse than no entry at all.
            $rolePermissions = DB::table('role_has_permissions')
                ->join('permissions', 'permissions.id', '=', 'role_has_permissions.permission_id')
                ->where('role_has_permissions.role_id', $roleId)
                ->pluck('permissions.name')
                ->all();

            $allowedChildren = array_filter(
                $childItems,
                fn ($name) => in_array($this->children[$name]['permission'], $rolePermissions, true),
                ARRAY_FILTER_USE_KEY
            );

            if (empty($allowedChildren)) {
                continue;
            }

            $headerStructureId = null;
            if ($modulesHeader) {
                $headerStructureId = optional(
                    RoleMenuStructure::where('role_id', $roleId)
                        ->where('master_menu_item_id', $modulesHeader->id)
                        ->whereNull('parent_id')
                        ->first()
                )->id;
            }

            $parentStructure = RoleMenuStructure::firstOrCreate(
                ['role_id' => $roleId, 'master_menu_item_id' => $parent->id, 'parent_id' => $headerStructureId],
                [
                    'order' => (int) RoleMenuStructure::where('role_id', $roleId)
                        ->where('parent_id', $headerStructureId)->max('order') + 1,
                ]
            );

            $order = 1;
            foreach ($allowedChildren as $childItem) {
                RoleMenuStructure::firstOrCreate(
                    ['role_id' => $roleId, 'master_menu_item_id' => $childItem->id, 'parent_id' => $parentStructure->id],
                    ['order' => $order++]
                );
            }
        }

        // 4. Call the certificate generator what it actually is.
        MasterMenuItem::where('route', 'school.generate-document.index')
            ->where('name', 'Generate Document')
            ->update(['name' => 'Certificates & Documents']);
    }

    public function down(): void
    {
        $itemIds = MasterMenuItem::where('module_key', 'id_cards')->pluck('id');
        RoleMenuStructure::whereIn('master_menu_item_id', $itemIds)->delete();
        MasterMenuItem::whereIn('id', $itemIds)->delete();

        MasterMenuItem::where('route', 'school.generate-document.index')
            ->where('name', 'Certificates & Documents')
            ->update(['name' => 'Generate Document']);
    }
};
