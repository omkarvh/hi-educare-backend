<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Point the sidebar "Class Timetable" entry at the read-only Teacher View for any
 * role that can no longer edit the builder.
 *
 * After the timetable-permission split (`2026_08_14_020000`), teachers are view-only
 * and the builder route (`school.timetable.index`) requires `academics.timetable.manage`.
 * But the sidebar is driven by `role_menu_structure`, which is NOT permission-filtered
 * for a role that has its own rows — so a teacher still saw a "Class Timetable" link
 * that now 403s. This repoints those rows to a new read-only "My Timetable" item
 * (`school.timetable.teachers`, gated on `academics.timetable.view`, which teachers
 * hold and which now auto-focuses the logged-in teacher's own grid).
 *
 * Roles that keep `manage` (school_admin, coordinators) keep the builder link.
 */
return new class extends Migration
{
    public function up(): void
    {
        // 1) Ensure a read-only "My Timetable" master menu item exists.
        $viewItemId = DB::table('master_menu_items')->where('route', 'school.timetable.teachers')->value('id');
        if (!$viewItemId) {
            $viewItemId = DB::table('master_menu_items')->insertGetId([
                'name'       => 'My Timetable',
                'route'      => 'school.timetable.teachers',
                'module_key' => 'academics',
                'icon'       => 'fas fa-fw fa-user-clock',
                'is_header'  => 0,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        $builderItemId = DB::table('master_menu_items')->where('route', 'school.timetable.index')->value('id');
        if (!$builderItemId) {
            return; // nothing to repoint
        }

        // Roles that can still edit the builder keep the builder link.
        $manageRoleIds = DB::table('role_has_permissions as rp')
            ->join('permissions as p', 'p.id', '=', 'rp.permission_id')
            ->where('p.name', 'academics.timetable.manage')
            ->pluck('rp.role_id')
            ->all();

        DB::table('role_menu_structure')
            ->where('master_menu_item_id', $builderItemId)
            ->when(!empty($manageRoleIds), fn($q) => $q->whereNotIn('role_id', $manageRoleIds))
            ->update(['master_menu_item_id' => $viewItemId, 'updated_at' => now()]);

        \App\Support\AdminMenuCache::bump();
    }

    public function down(): void
    {
        $builderItemId = DB::table('master_menu_items')->where('route', 'school.timetable.index')->value('id');
        $viewItemId    = DB::table('master_menu_items')->where('route', 'school.timetable.teachers')->value('id');

        if ($builderItemId && $viewItemId) {
            $manageRoleIds = DB::table('role_has_permissions as rp')
                ->join('permissions as p', 'p.id', '=', 'rp.permission_id')
                ->where('p.name', 'academics.timetable.manage')
                ->pluck('rp.role_id')
                ->all();

            // Restore the builder link for the roles we repointed.
            DB::table('role_menu_structure')
                ->where('master_menu_item_id', $viewItemId)
                ->when(!empty($manageRoleIds), fn($q) => $q->whereNotIn('role_id', $manageRoleIds))
                ->update(['master_menu_item_id' => $builderItemId, 'updated_at' => now()]);
        }

        \App\Support\AdminMenuCache::bump();
    }
};
