<?php

use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    public function up(): void
    {
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        Permission::firstOrCreate(['name' => 'inventory.reports.view']);

        // Backward compatibility: anyone who already manages inventory gets reports.
        if ($legacy = Permission::where('name', 'inventory.manage')->first()) {
            foreach ($legacy->roles as $role) {
                $role->givePermissionTo('inventory.reports.view');
            }
            foreach ($legacy->users as $user) {
                $user->givePermissionTo('inventory.reports.view');
            }
        }
        if ($admin = Role::where('name', 'school_admin')->first()) {
            $admin->givePermissionTo('inventory.reports.view');
        }

        app()[PermissionRegistrar::class]->forgetCachedPermissions();
    }

    public function down(): void
    {
        app()[PermissionRegistrar::class]->forgetCachedPermissions();
        Permission::where('name', 'inventory.reports.view')->delete();
        app()[PermissionRegistrar::class]->forgetCachedPermissions();
    }
};
