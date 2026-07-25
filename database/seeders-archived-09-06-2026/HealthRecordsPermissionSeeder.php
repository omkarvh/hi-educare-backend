<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class HealthRecordsPermissionSeeder extends Seeder
{
    public function run(): void
    {
        // Reset cached roles and permissions
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        // --- DEFINE HEALTH PERMISSIONS ---
        $permissions = [
            'student.health.view',
            'student.health.manage',
        ];

        foreach ($permissions as $permission) {
            Permission::firstOrCreate(['name' => $permission]);
        }

        // --- ASSIGN PERMISSIONS TO ROLES ---
        
        // SCHOOL ADMIN
        $adminRole = Role::firstOrCreate(['name' => 'school_admin']);
        $adminRole->givePermissionTo($permissions); // Gives both view and manage

        // TEACHER
        $teacherRole = Role::firstOrCreate(['name' => 'teacher']);
        $teacherRole->givePermissionTo(['student.health.view']); // Only view
        
        // NURSE / DOCTOR (Optional future role, could add later)
        // $nurseRole = Role::firstOrCreate(['name' => 'nurse']);
        // $nurseRole->givePermissionTo($permissions);
    }
}
