<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Reset cached roles and permissions
        app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();

        // Create the specific dashboard permission
        $permission = Permission::firstOrCreate(['name' => 'frontoffice.dashboard.view']);

        // Assign to School Admin
        $adminRole = Role::where('name', 'school_admin')->first();
        if ($adminRole) {
            $adminRole->givePermissionTo($permission);
        }

        // Assign to Receptionist (if exists)
        $receptionistRole = Role::where('name', 'receptionist')->first();
        if ($receptionistRole) {
            $receptionistRole->givePermissionTo($permission);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();
        $permission = Permission::where('name', 'frontoffice.dashboard.view')->first();
        
        if ($permission) {
            // Detach from all roles
            $roles = Role::all();
            foreach ($roles as $role) {
                $role->revokePermissionTo($permission);
            }
            // Delete permission
            $permission->delete();
        }
    }
};
