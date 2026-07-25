<?php

namespace Database\Seeders;

use App\Models\MasterMenuItem;
use App\Models\RoleMenuStructure;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;

/**
 * Adds the "Fee Data Audit" screen to the Finance & Fees sidebar menu
 * for the school_admin role. Idempotent — safe to run multiple times.
 *
 *   php artisan db:seed --class=FeeAuditMenuSeeder
 */
class FeeAuditMenuSeeder extends Seeder
{
    public function run(): void
    {
        $auditItem = MasterMenuItem::firstOrCreate(
            ['route' => 'school.fee-audit.index'],
            ['name' => 'Fee Data Audit', 'icon' => 'fas fa-fw fa-user-shield', 'module_key' => null, 'is_header' => false]
        );

        $schoolAdminRole = Role::where('name', 'school_admin')->first();
        if (!$schoolAdminRole) {
            $this->command->warn('school_admin role not found. Menu item created but not linked.');
            return;
        }

        $financeMenuItem = MasterMenuItem::where('name', 'Finance & Fees')
            ->where('is_header', false)
            ->first();

        if (!$financeMenuItem) {
            $this->command->warn('"Finance & Fees" menu item not found. Add "Fee Data Audit" via the Menu Builder.');
            return;
        }

        $financeStructure = RoleMenuStructure::where('role_id', $schoolAdminRole->id)
            ->where('master_menu_item_id', $financeMenuItem->id)
            ->first();

        if (!$financeStructure) {
            $this->command->warn('"Finance & Fees" not linked to school_admin role. Add "Fee Data Audit" via the Menu Builder.');
            return;
        }

        $maxOrder = RoleMenuStructure::where('role_id', $schoolAdminRole->id)
            ->where('parent_id', $financeStructure->id)
            ->max('order') ?? 0;

        RoleMenuStructure::firstOrCreate(
            ['role_id' => $schoolAdminRole->id, 'master_menu_item_id' => $auditItem->id],
            ['parent_id' => $financeStructure->id, 'order' => $maxOrder + 1]
        );

        $this->command->info('"Fee Data Audit" menu item seeded under Finance & Fees for school_admin.');
    }
}
