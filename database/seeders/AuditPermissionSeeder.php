<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class AuditPermissionSeeder extends Seeder
{
    public function run(): void
    {
        // Reset cached roles and permissions
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        // Define permissions for the audit trail
        $permissions = [
            'system.audit_trail.view',
            'system.audit_trail.clear',
        ];

        foreach ($permissions as $permission) {
            Permission::findOrCreate($permission, 'web');
        }

        // Assign all new permissions to the school_admin role
        $adminRole = Role::findByName('school_admin', 'web');
        if ($adminRole) {
            $adminRole->givePermissionTo($permissions);
        }
    }
}