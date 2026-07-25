<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Permission for the academic session context switcher (topbar pin).
 *
 * `academics.session.switch` gates the topbar dropdown that pins the panel to
 * a past/upcoming session (per-user; never flips the global `is_current`).
 * Granted to school_admin only — teachers/accountants still see the session
 * label but cannot switch. The whole feature additionally sits behind the
 * `features.academic_context` config flag (default OFF), so this migration
 * changes nothing visible on its own.
 *
 * Data safety: inserts one row in `permissions` and one pivot row per
 * school_admin role — idempotent (firstOrCreate / givePermissionTo skip
 * duplicates), no school or student data touched, fully reversible.
 */
return new class extends Migration
{
    private string $permission = 'academics.session.switch';

    public function up(): void
    {
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        Permission::firstOrCreate(['name' => $this->permission, 'guard_name' => 'web']);

        foreach (Role::where('name', 'school_admin')->where('guard_name', 'web')->get() as $role) {
            $role->givePermissionTo($this->permission);
        }

        app()[PermissionRegistrar::class]->forgetCachedPermissions();
    }

    public function down(): void
    {
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        if ($perm = Permission::where('name', $this->permission)->where('guard_name', 'web')->first()) {
            $perm->delete();
        }

        app()[PermissionRegistrar::class]->forgetCachedPermissions();
    }
};
