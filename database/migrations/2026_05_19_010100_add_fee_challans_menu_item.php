<?php

declare(strict_types=1);

use App\Models\MasterMenuItem;
use App\Models\RoleMenuStructure;
use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Role;

/**
 * Adds "Fee Challans" menu item under Finance & Fees for school_admin.
 */
return new class extends Migration
{
    public function up(): void
    {
        // 1. Create the MasterMenuItem
        $menuItem = MasterMenuItem::firstOrCreate(
            ['route' => 'school.fee-challans.index'],
            [
                'name' => 'Fee Challans',
                'icon' => 'fas fa-fw fa-file-invoice',
                'module_key' => null,
                'is_header' => false,
            ]
        );

        // 2. Link to school_admin role under "Finance & Fees"
        $adminRole = Role::where('name', 'school_admin')->first();
        if (!$adminRole) {
            return;
        }

        $financeMenuItem = MasterMenuItem::where('name', 'Finance & Fees')
            ->where('is_header', false)
            ->first();

        if (!$financeMenuItem) {
            return;
        }

        $financeStructure = RoleMenuStructure::where('role_id', $adminRole->id)
            ->where('master_menu_item_id', $financeMenuItem->id)
            ->first();

        if (!$financeStructure) {
            return;
        }

        // Place after "Online Transactions" (order=4), before "Assign Fees" (order=5)
        // Bump all existing items with order >= 5 up by 1
        RoleMenuStructure::where('role_id', $adminRole->id)
            ->where('parent_id', $financeStructure->id)
            ->where('order', '>=', 5)
            ->increment('order');

        // Insert at order 5
        RoleMenuStructure::firstOrCreate(
            [
                'role_id' => $adminRole->id,
                'master_menu_item_id' => $menuItem->id,
            ],
            [
                'parent_id' => $financeStructure->id,
                'order' => 5,
            ]
        );
    }

    public function down(): void
    {
        $menuItem = MasterMenuItem::where('route', 'school.fee-challans.index')->first();
        if ($menuItem) {
            RoleMenuStructure::where('master_menu_item_id', $menuItem->id)->delete();
            $menuItem->delete();
        }
    }
};
