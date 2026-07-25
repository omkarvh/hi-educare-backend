<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class WhiteboardPermissionSeeder extends Seeder
{
    public function run(): void
    {
        // Reset cached roles and permissions
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        // --- DEFINE WHITEBOARD PERMISSIONS ---
        $permissions = [
            'whiteboard.manage', // Can create, edit, delete any whiteboard
            'whiteboard.view',   // Can view whiteboards
        ];

        foreach ($permissions as $permission) {
            Permission::firstOrCreate(['name' => $permission]);
        }

        // --- ASSIGN PERMISSIONS TO ROLES ---

        // SCHOOL ADMIN — full access
        $adminRole = Role::firstOrCreate(['name' => 'school_admin']);
        $adminRole->givePermissionTo($permissions);

        // TEACHER — full access
        $teacherRole = Role::firstOrCreate(['name' => 'teacher']);
        $teacherRole->givePermissionTo($permissions);
        
        // RECEPTIONIST - full access based on WhiteboardTool default roles
        $receptionistRole = Role::firstOrCreate(['name' => 'receptionist']);
        $receptionistRole->givePermissionTo($permissions);
    }
}
