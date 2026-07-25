<?php

use App\Models\MasterMenuItem;
use App\Models\RoleMenuStructure;
use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Phase 3: accounting permissions + the "Accounts Dashboard" sidebar entry point
 * (the rest of the accounting tools live in the in-page top-submenu, mirroring HR).
 */
return new class extends Migration
{
    /** All accounting permissions. View-level ones are also granted to fee/accounts managers. */
    private array $all = [
        'accounting.dashboard.view',
        'accounting.chart_of_accounts.view',
        'accounting.chart_of_accounts.manage',
        'accounting.day_book.view',
        'accounting.bank_reconciliation.manage',
        'accounting.journal.adjust',
        'accounting.tally_export.manage',
    ];

    private array $viewLevel = [
        'accounting.dashboard.view',
        'accounting.chart_of_accounts.view',
        'accounting.day_book.view',
        'accounting.tally_export.manage',
    ];

    public function up(): void
    {
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        foreach ($this->all as $name) {
            Permission::firstOrCreate(['name' => $name]);
        }

        // Full access for the school admin and the dedicated accountant role.
        foreach (['school_admin', 'accountant'] as $roleName) {
            if ($role = Role::where('name', $roleName)->first()) {
                $role->givePermissionTo($this->all);
            }
        }

        // Anyone who can already manage income/expense gets the daily view tools.
        $existing = Permission::whereIn('name', ['accounts.income.manage', 'accounts.expense.manage'])->get();
        foreach ($existing as $perm) {
            foreach ($perm->roles as $role) {
                $role->givePermissionTo($this->viewLevel);
            }
            foreach ($perm->users as $user) {
                $user->givePermissionTo($this->viewLevel);
            }
        }

        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        // Add "Accounts Dashboard" as the first child of the "Accounts" menu group.
        $dashboardItem = MasterMenuItem::firstOrCreate(
            ['route' => 'school.accounting.dashboard'],
            [
                'name'       => 'Accounts Dashboard',
                'module_key' => 'accounts',
                'icon'       => 'fas fa-fw fa-tachometer-alt',
                'is_header'  => false,
            ]
        );

        $accountsParent = MasterMenuItem::where('name', 'Accounts')->whereNull('route')->first()
            ?? MasterMenuItem::where('name', 'Accounts')->first();

        if ($accountsParent) {
            $parentStructures = RoleMenuStructure::where('master_menu_item_id', $accountsParent->id)->get();

            foreach ($parentStructures as $parentStructure) {
                $exists = RoleMenuStructure::where('role_id', $parentStructure->role_id)
                    ->where('master_menu_item_id', $dashboardItem->id)
                    ->where('parent_id', $parentStructure->id)
                    ->exists();

                if (!$exists) {
                    RoleMenuStructure::where('parent_id', $parentStructure->id)->increment('order');
                    RoleMenuStructure::create([
                        'role_id'             => $parentStructure->role_id,
                        'master_menu_item_id' => $dashboardItem->id,
                        'parent_id'           => $parentStructure->id,
                        'order'               => 1,
                    ]);
                }
            }
        }
    }

    public function down(): void
    {
        if ($dashboardItem = MasterMenuItem::where('route', 'school.accounting.dashboard')->first()) {
            RoleMenuStructure::where('master_menu_item_id', $dashboardItem->id)->delete();
            $dashboardItem->delete();
        }

        app()[PermissionRegistrar::class]->forgetCachedPermissions();
        Permission::whereIn('name', $this->all)->delete();
        app()[PermissionRegistrar::class]->forgetCachedPermissions();
    }
};
