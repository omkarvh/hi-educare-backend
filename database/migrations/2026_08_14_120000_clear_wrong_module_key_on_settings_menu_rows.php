<?php

use App\Support\AdminMenuCache;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Clears the wrong `module_key` on the "Settings & Billing" menu rows.
 *
 * MasterMenuSeeder assigned module_key in blocks, and the Settings & Billing
 * block inherited 'student_info'. So School Settings, Roles & Permissions,
 * Audit Trail, Payment Gateway, Module Settings, Subscription and the two
 * cross-module report screens have all been filed under Student Information.
 *
 * WHY THIS WAS INVISIBLE: RoleMenuPayload::buildMenuItem() only consults
 * module_key to decide VISIBILITY, and 'student_info' is a core module — core
 * modules skip every plan/disabled/restricted check. So a wrong-but-core key
 * behaves exactly like a correct one, and nothing ever surfaced the error. It
 * only became visible once the ERP Navigator started grouping screens BY
 * module and put "School Settings" inside Student Information.
 *
 * WHY NULL AND NOT A NEW KEY: null is the only behaviour-preserving value.
 *   - 'student_info' -> is_core true  -> checks skipped -> visible
 *   - null           -> `if ($moduleKey)` false -> checks skipped -> visible
 *   - 'system'       -> NOT in config/modules.php -> is_core false -> fails the
 *                       in_array($key, $planFeatures) check -> RETURNS NULL and
 *                       the screen VANISHES for every user.
 * These screens belong to no sellable module, and every key in
 * config/modules.php is something a plan can sell and a school can switch off,
 * so inventing one for them would be wrong twice over.
 *
 * With module_key cleared, the ERP Navigator classifies them from the route
 * name instead (config/erp_map.php `route_prefixes`), which is where a screen
 * like school.settings.index says what it is anyway.
 */
return new class extends Migration
{
    /**
     * Keyed by route so the fix is precise: nothing here touches a row that is
     * legitimately student_info (Student List, Behavior Records, TC & Exit…).
     */
    private const ROUTES = [
        'school.settings.index',
        'school.settings.notifications',
        'school.roles.index',
        'school.modules.index',
        'school.gateways.index',
        'school.audit-trail.index',
        'school.subscription.index',
        'school.subscription.history',
        'school.reports.index',
        'school.reports.staff-attendance.index',
    ];

    public function up(): void
    {
        DB::table('master_menu_items')
            ->whereIn('route', self::ROUTES)
            ->where('module_key', 'student_info')
            ->update(['module_key' => null]);

        // The "Settings & Billing" header carries the same wrong key. Headers
        // are matched by name because they have no route.
        DB::table('master_menu_items')
            ->where('name', 'Settings & Billing')
            ->where('is_header', 1)
            ->where('module_key', 'student_info')
            ->update(['module_key' => null]);

        // A query-builder update bypasses Eloquent events, so the bump that
        // MasterMenuItem::booted() would normally fire never happens. Every
        // cached sidebar payload must be invalidated by hand or the old
        // grouping survives for an hour.
        AdminMenuCache::bump();
    }

    public function down(): void
    {
        DB::table('master_menu_items')
            ->whereIn('route', self::ROUTES)
            ->whereNull('module_key')
            ->update(['module_key' => 'student_info']);

        DB::table('master_menu_items')
            ->where('name', 'Settings & Billing')
            ->where('is_header', 1)
            ->whereNull('module_key')
            ->update(['module_key' => 'student_info']);

        AdminMenuCache::bump();
    }
};
