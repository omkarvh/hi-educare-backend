<?php

declare(strict_types=1);

use App\Models\MasterMenuItem;
use App\Models\RoleMenuStructure;
use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Role;

/**
 * Adds the "Survey Dashboard" (landing) and "Survey Guide" children under the
 * existing "Surveys & Feedback" group for school_admin, mirroring every other
 * module's Dashboard/Guide pair. Dashboard sorts first (order 0).
 */
return new class extends Migration
{
    public function up(): void
    {
        $parent = MasterMenuItem::firstOrCreate(
            ['name' => 'Surveys & Feedback'],
            ['route' => null, 'module_key' => 'survey', 'icon' => 'fas fa-fw fa-poll', 'is_header' => false]
        );

        $items = [
            ['name' => 'Survey Dashboard', 'route' => 'school.survey.dashboard', 'icon' => 'fas fa-fw fa-tachometer-alt', 'order' => 0],
            ['name' => 'Survey Guide',     'route' => 'school.survey.guide',     'icon' => 'fas fa-fw fa-book-open',      'order' => 6],
        ];

        $admin = Role::where('name', 'school_admin')->first();
        if (!$admin) {
            return;
        }

        // The parent group's structure row for this role.
        $parentStructure = RoleMenuStructure::where('role_id', $admin->id)
            ->where('master_menu_item_id', $parent->id)
            ->first();
        if (!$parentStructure) {
            return; // group not present for this role yet — nothing to attach to
        }

        foreach ($items as $def) {
            $item = MasterMenuItem::firstOrCreate(
                ['route' => $def['route']],
                ['name' => $def['name'], 'module_key' => 'survey', 'icon' => $def['icon'], 'is_header' => false]
            );

            RoleMenuStructure::firstOrCreate(
                [
                    'role_id'             => $admin->id,
                    'master_menu_item_id' => $item->id,
                    'parent_id'           => $parentStructure->id,
                ],
                ['order' => $def['order']]
            );
        }
    }

    public function down(): void
    {
        $routes = ['school.survey.dashboard', 'school.survey.guide'];
        $ids = MasterMenuItem::whereIn('route', $routes)->pluck('id');
        RoleMenuStructure::whereIn('master_menu_item_id', $ids)->delete();
        MasterMenuItem::whereIn('id', $ids)->delete();
    }
};
