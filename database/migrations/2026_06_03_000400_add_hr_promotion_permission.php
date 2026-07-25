<?php

use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    private string $permission = 'hr.promotion.manage';

    public function up(): void
    {
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        Permission::firstOrCreate(['name' => $this->permission]);

        // Backfill: anyone who can manage staff can manage promotions.
        if ($staffManage = Permission::where('name', 'hr.staff.manage')->first()) {
            foreach ($staffManage->roles as $role) {
                $role->givePermissionTo($this->permission);
            }
            foreach ($staffManage->users as $user) {
                $user->givePermissionTo($this->permission);
            }
        }

        if ($admin = Role::where('name', 'school_admin')->first()) {
            $admin->givePermissionTo($this->permission);
        }

        app()[PermissionRegistrar::class]->forgetCachedPermissions();
    }

    public function down(): void
    {
        app()[PermissionRegistrar::class]->forgetCachedPermissions();
        Permission::where('name', $this->permission)->delete();
        app()[PermissionRegistrar::class]->forgetCachedPermissions();
    }
};
