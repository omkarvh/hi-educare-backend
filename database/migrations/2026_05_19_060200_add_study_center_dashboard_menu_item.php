<?php

declare(strict_types=1);

use App\Models\MasterMenuItem;
use App\Models\RoleMenuStructure;
use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Role;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Create the MasterMenuItem
        $menuItem = MasterMenuItem::firstOrCreate(
            ['route' => 'school.study-center.dashboard'],
            [
                'name' => 'Dashboard',
                'icon' => 'fas fa-fw fa-tachometer-alt',
                'module_key' => 'study_center',
                'is_header' => false,
            ]
        );

        // 2. Link to school_admin role under "Study Center"
        $adminRole = Role::where('name', 'school_admin')->first();
        if (!$adminRole) {
            return;
        }

        $studyCenterMenuItem = MasterMenuItem::where('name', 'Study Center')
            ->where('is_header', false)
            ->first();

        if (!$studyCenterMenuItem) {
            return;
        }

        $studyCenterStructure = RoleMenuStructure::where('role_id', $adminRole->id)
            ->where('master_menu_item_id', $studyCenterMenuItem->id)
            ->first();

        if (!$studyCenterStructure) {
            return;
        }

        // Shift all existing child items under Study Center down by incrementing order
        RoleMenuStructure::where('role_id', $adminRole->id)
            ->where('parent_id', $studyCenterStructure->id)
            ->increment('order');

        // Insert Dashboard at order 1
        RoleMenuStructure::firstOrCreate(
            [
                'role_id' => $adminRole->id,
                'master_menu_item_id' => $menuItem->id,
            ],
            [
                'parent_id' => $studyCenterStructure->id,
                'order' => 1,
            ]
        );
    }

    public function down(): void
    {
        $menuItem = MasterMenuItem::where('route', 'school.study-center.dashboard')->first();
        if ($menuItem) {
            RoleMenuStructure::where('master_menu_item_id', $menuItem->id)->delete();
            $menuItem->delete();
        }
    }
};
