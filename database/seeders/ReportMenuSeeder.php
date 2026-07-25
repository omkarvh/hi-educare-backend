<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\MasterMenuItem;
use App\Models\RoleMenuStructure;
use Spatie\Permission\Models\Role;

class ReportMenuSeeder extends Seeder
{
    public function run(): void
    {
        $adminRole = Role::findByName('school_admin', 'web');
        $accountantRole = Role::findByName('accountant', 'web');

        // Find the main "Reports & Analytics" parent menu item
        $parentMenu = RoleMenuStructure::whereHas('masterMenuItem', function ($query) {
            $query->where('name', 'Reports & Analytics');
        })->where('role_id', $adminRole->id)->first();

        if (!$parentMenu) {
            return; // Exit if the parent menu doesn't exist
        }

        // Create a new "Finance Reports" submenu parent
        $financeParent = MasterMenuItem::firstOrCreate(
            ['name' => 'Finance Reports'],
            ['route' => '#', 'icon' => 'fas fa-fw fa-dollar-sign', 'is_header' => 0]
        );
        
        // Add Finance submenu to Admin role
        $financeParentMenu = RoleMenuStructure::firstOrCreate(
            ['role_id' => $adminRole->id, 'master_menu_item_id' => $financeParent->id],
            ['parent_id' => $parentMenu->id, 'order' => 2]
        );
        
        // Add Finance submenu to Accountant role
        $accountantFinanceParentMenu = RoleMenuStructure::firstOrCreate(
            ['role_id' => $accountantRole->id, 'master_menu_item_id' => $financeParent->id],
            ['parent_id' => null, 'order' => 1] // Accountants might only see this
        );

        // --- Child Menu Items ---
        $dailyCollectionChild = MasterMenuItem::firstOrCreate(
            ['route' => 'school.reports.finance.daily-collection'],
            ['name' => 'Daily Collection', 'icon' => 'far fa-fw fa-circle']
        );
        RoleMenuStructure::firstOrCreate(
            ['role_id' => $adminRole->id, 'master_menu_item_id' => $dailyCollectionChild->id],
            ['parent_id' => $financeParentMenu->id, 'order' => 1]
        );
        RoleMenuStructure::firstOrCreate( // Also for accountant
            ['role_id' => $accountantRole->id, 'master_menu_item_id' => $dailyCollectionChild->id],
            ['parent_id' => $accountantFinanceParentMenu->id, 'order' => 1]
        );


        $feeTypeChild = MasterMenuItem::firstOrCreate(
            ['route' => 'school.reports.finance.fee-type-collection'],
            ['name' => 'Fee Type Collection', 'icon' => 'far fa-fw fa-circle']
        );
        RoleMenuStructure::firstOrCreate(
            ['role_id' => $adminRole->id, 'master_menu_item_id' => $feeTypeChild->id],
            ['parent_id' => $financeParentMenu->id, 'order' => 2]
        );
        RoleMenuStructure::firstOrCreate( // Also for accountant
            ['role_id' => $accountantRole->id, 'master_menu_item_id' => $feeTypeChild->id],
            ['parent_id' => $accountantFinanceParentMenu->id, 'order' => 2]
        );
    }
}