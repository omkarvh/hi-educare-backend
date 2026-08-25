<?php

declare(strict_types=1);

use App\Support\AdminMenuCache;
use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Gates the ERP Navigator (School > Explore) behind two permissions.
 *
 * The Navigator was initially ungated on the reasoning that it only lists
 * screens the viewer could already reach from their own sidebar. That holds for
 * a user's OWN map, but not for the role switcher: previewing another role
 * tells any employee exactly which screens sit behind Payroll, Audit Trail,
 * Backup Management and Subscription. That is reconnaissance, and plenty of
 * schools will not want a receptionist holding a map of the admin panel.
 *
 * Hence two permissions rather than one blunt switch — seeing your own map and
 * inspecting somebody else's are different risks and deserve separate answers:
 *
 *   system.navigator.view          — open the Navigator at all (own map only).
 *   system.navigator.preview_roles — use the "I am a…" switcher to view the
 *                                    map of a role other than your own.
 *
 * Both are granted to school_admin ONLY. Every other role — including the ones
 * with no curated menu layout — loses the sidebar entry and 403s on the route
 * until an admin grants it in School > Roles & Permissions. That is the
 * conservative default on purpose: a school that wants its teachers to have the
 * map can opt in, and a school that does not need do nothing.
 *
 * Idempotent.
 */
return new class extends Migration
{
    /** @var list<string> */
    private array $permissions = [
        'system.navigator.view',
        'system.navigator.preview_roles',
    ];

    public function up(): void
    {
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        foreach ($this->permissions as $name) {
            Permission::firstOrCreate(['name' => $name, 'guard_name' => 'web']);
        }

        // Deliberately school_admin only — no backfill onto other roles. The
        // whole point of gating this is that the default is closed.
        if ($admin = Role::where('name', 'school_admin')->where('guard_name', 'web')->first()) {
            $admin->givePermissionTo($this->permissions);
        }

        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        // The sidebar entry is now permission-filtered, so every cached sidebar
        // payload must be rebuilt.
        AdminMenuCache::bump();
    }

    public function down(): void
    {
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        Permission::whereIn('name', $this->permissions)->delete();

        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        AdminMenuCache::bump();
    }
};
