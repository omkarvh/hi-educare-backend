<?php

namespace Database\Seeders;

use App\Models\MasterMenuItem;
use App\Models\NotificationType;
use App\Models\RoleMenuStructure;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;

class DueSlipSeeder extends Seeder
{
    /**
     * Seed Due Slip menu items and notification type.
     * Safe to run multiple times (idempotent via firstOrCreate).
     */
    public function run(): void
    {
        // 1. Seed Notification Type
        NotificationType::firstOrCreate(
            ['name' => 'due_slip_generated'],
            [
                'description' => 'Notify parents when monthly due slips are generated.',
                'is_active' => true,
                'icon' => 'fas fa-file-invoice',
            ]
        );

        // 2. Create MasterMenuItems
        $generateItem = MasterMenuItem::firstOrCreate(
            ['route' => 'school.due-slips.index'],
            ['name' => 'Generate Due Slip', 'icon' => 'fas fa-fw fa-file-invoice-dollar', 'module_key' => null, 'is_header' => false]
        );

        $historyItem = MasterMenuItem::firstOrCreate(
            ['route' => 'school.due-slips.history'],
            ['name' => 'Due Slip History', 'icon' => 'fas fa-fw fa-history', 'module_key' => null, 'is_header' => false]
        );

        // 3. Link to the sidebar for school_admin role
        $schoolAdminRole = Role::where('name', 'school_admin')->first();
        if (!$schoolAdminRole) {
            $this->command->warn('school_admin role not found. Menu items created but not linked.');
            return;
        }

        // Find the "Finance & Fees" submenu parent in RoleMenuStructure
        // It's a non-header item named "Finance & Fees" under the MANAGEMENT header
        $financeMenuItem = MasterMenuItem::where('name', 'Finance & Fees')
            ->where('is_header', false)
            ->first();

        if (!$financeMenuItem) {
            $this->command->warn('"Finance & Fees" menu item not found. You may need to add Due Slip items via the Menu Builder.');
            return;
        }

        $financeStructure = RoleMenuStructure::where('role_id', $schoolAdminRole->id)
            ->where('master_menu_item_id', $financeMenuItem->id)
            ->first();

        if (!$financeStructure) {
            $this->command->warn('"Finance & Fees" not linked to school_admin role. Add Due Slip items via the Menu Builder.');
            return;
        }

        // Get max order under Finance & Fees
        $maxOrder = RoleMenuStructure::where('role_id', $schoolAdminRole->id)
            ->where('parent_id', $financeStructure->id)
            ->max('order') ?? 0;

        // Insert menu structure entries
        RoleMenuStructure::firstOrCreate(
            ['role_id' => $schoolAdminRole->id, 'master_menu_item_id' => $generateItem->id],
            ['parent_id' => $financeStructure->id, 'order' => $maxOrder + 1]
        );

        RoleMenuStructure::firstOrCreate(
            ['role_id' => $schoolAdminRole->id, 'master_menu_item_id' => $historyItem->id],
            ['parent_id' => $financeStructure->id, 'order' => $maxOrder + 2]
        );

        $this->command->info('Due Slip menu items and notification type seeded successfully.');
    }
}
