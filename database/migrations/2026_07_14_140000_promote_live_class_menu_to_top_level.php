<?php

declare(strict_types=1);

use App\Models\MasterMenuItem;
use App\Models\RoleMenuStructure;
use App\Support\AdminMenuCache;
use Illuminate\Database\Migrations\Migration;

/**
 * Promote "Live Classes" from a Study Center child into its own top-level
 * MODULES group (like QR Attendance / OSM / PTM / Assessment), gated by the
 * `live_class` module key.
 *
 * Idempotent and non-truncating: it re-parents the existing "Live Classes"
 * menu item to the MODULES header for every role that has it, converts it into
 * a group, and hangs the schedule + settings pages under it.
 */
return new class extends Migration
{
    public function up(): void
    {
        // 1. Turn the existing "Live Classes" link into a top-level module group.
        $group = MasterMenuItem::where('name', 'Live Classes')->first();
        if ($group) {
            $group->update([
                'route'      => null, // groups have no route of their own
                'module_key' => 'live_class',
                'icon'       => 'fas fa-fw fa-video',
                'is_header'  => false,
            ]);
        } else {
            $group = MasterMenuItem::create([
                'name'       => 'Live Classes',
                'route'      => null,
                'module_key' => 'live_class',
                'icon'       => 'fas fa-fw fa-video',
                'is_header'  => false,
            ]);
        }

        // 2. Child pages (route is now free since the group no longer owns it).
        $manage = MasterMenuItem::firstOrCreate(
            ['route' => 'school.study-center.live-classes.index'],
            ['name' => 'Manage Live Classes', 'module_key' => 'live_class', 'icon' => 'fas fa-fw fa-chalkboard-teacher', 'is_header' => false]
        );
        $settings = MasterMenuItem::firstOrCreate(
            ['route' => 'school.study-center.live-classes.settings'],
            ['name' => 'Live Class Settings', 'module_key' => 'live_class', 'icon' => 'fas fa-fw fa-cog', 'is_header' => false]
        );

        $modulesHeader = MasterMenuItem::where('name', 'MODULES')->where('is_header', true)->first();

        // 3. Re-home the group at the top of MODULES for every role that has it.
        $structures = RoleMenuStructure::where('master_menu_item_id', $group->id)->get();

        foreach ($structures as $structure) {
            $roleId = $structure->role_id;

            $headerStructureId = $modulesHeader
                ? RoleMenuStructure::where('role_id', $roleId)
                    ->where('master_menu_item_id', $modulesHeader->id)
                    ->whereNull('parent_id')
                    ->value('id')
                : null;

            // Move to top of MODULES (unless already there).
            if ($structure->parent_id !== $headerStructureId) {
                $minOrder = RoleMenuStructure::where('role_id', $roleId)
                    ->where('parent_id', $headerStructureId)
                    ->min('order');
                $structure->update([
                    'parent_id' => $headerStructureId,
                    'order'     => ($minOrder ?? 1) - 1, // sits first among modules
                ]);
            }

            // Hang the two pages under the group.
            RoleMenuStructure::firstOrCreate(
                ['role_id' => $roleId, 'master_menu_item_id' => $manage->id, 'parent_id' => $structure->id],
                ['order' => 1]
            );
            RoleMenuStructure::firstOrCreate(
                ['role_id' => $roleId, 'master_menu_item_id' => $settings->id, 'parent_id' => $structure->id],
                ['order' => 2]
            );
        }

        AdminMenuCache::bump();
    }

    public function down(): void
    {
        $group = MasterMenuItem::where('name', 'Live Classes')->first();
        $manage = MasterMenuItem::where('route', 'school.study-center.live-classes.index')->first();
        $settings = MasterMenuItem::where('route', 'school.study-center.live-classes.settings')->first();

        // Remove the child structures + child items.
        foreach (array_filter([$manage, $settings]) as $item) {
            RoleMenuStructure::where('master_menu_item_id', $item->id)->delete();
        }
        if ($settings) {
            $settings->delete();
        }

        // Restore the group to a plain link under Study Center is non-trivial to
        // reverse precisely; return it to a routed link so it still works.
        if ($group) {
            $group->update([
                'route'     => 'school.study-center.live-classes.index',
                'is_header' => false,
            ]);
        }

        AdminMenuCache::bump();
    }
};
