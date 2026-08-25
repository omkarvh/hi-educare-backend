<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * `transport.drivers.manage` — managing who can sign in to a bus.
 *
 * Separate from `transport.manage` because issuing and revoking driver
 * credentials is a different job from editing routes and fares. Granted to
 * every role that already holds `transport.manage`, so nobody who could do
 * this yesterday is locked out today; it can then be taken away selectively.
 *
 * Idempotent.
 */
return new class extends Migration
{
    private string $permission = 'transport.drivers.manage';

    public function up(): void
    {
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        Permission::firstOrCreate(['name' => $this->permission]);

        $roles = Role::whereHas('permissions', fn ($q) => $q->where('name', 'transport.manage'))->get();

        foreach ($roles as $role) {
            $role->givePermissionTo($this->permission);
        }

        // Belt and braces: a fresh install where school_admin has not been given
        // transport.manage yet should still end up able to manage drivers.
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
