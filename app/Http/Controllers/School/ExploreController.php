<?php

declare(strict_types=1);

namespace App\Http\Controllers\School;

use App\Http\Controllers\Controller;
use App\Services\ErpMap\ActionCatalog;
use App\Services\ErpMap\ErpMapService;
use App\Services\ErpMap\JourneyStatus;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Spatie\Permission\Models\Role;

/**
 * The ERP Navigator — School > Explore.
 *
 * Deliberately ungated. Every screen the page lists has already passed the
 * plan / disabled-module / restricted-module / permission filters inside
 * RoleMenuPayload, so the payload contains exactly what the selected role could
 * reach from the sidebar anyway. A permission gate here would hide the map from
 * the people who most need it (a new teacher on a narrow role) while protecting
 * nothing.
 *
 * TWO GATES, NOT ONE. The route requires `system.navigator.view` to open the
 * page at all. The "I am a…" switcher additionally requires
 * `system.navigator.preview_roles`, because the two carry different risk:
 *
 *   - Your own map lists only screens you could already reach from your own
 *     sidebar, so it discloses nothing new.
 *   - Another role's map tells any employee precisely which screens sit behind
 *     Payroll, Audit Trail, Backup Management and Subscription. That is useful
 *     to an admin configuring roles and useful to an insider probing the panel,
 *     and a school gets to decide which it is.
 *
 * Both default to school_admin only. Without the second permission the switcher
 * is not rendered AND `?role=` is ignored — the gate is enforced here, not by
 * hiding the chips, so hand-typing the query string changes nothing.
 */
class ExploreController extends Controller
{
    public function index(
        Request $request,
        ErpMapService $map,
        JourneyStatus $journey,
        ActionCatalog $actions
    ): View {
        $user = $request->user();
        $school = $user?->school;

        $canPreviewRoles = (bool) $user?->can('system.navigator.preview_roles');

        // Building the list at all is what the permission buys — an unpermitted
        // user gets an empty collection, so the view renders no switcher.
        $roles = $canPreviewRoles ? $this->switchableRoles() : collect();
        $ownRoleId = (int) ($user?->roles->first()->id ?? 0);

        // Only a role in the switchable list may be previewed, so an arbitrary
        // ?role=999 — or any ?role= at all without the permission, since the
        // list is then empty — never reaches RoleMenuPayload.
        $requestedId = (int) $request->query('role', 0);
        $activeRoleId = $roles->has($requestedId) ? $requestedId : $ownRoleId;

        $isPreview = $activeRoleId !== $ownRoleId && $activeRoleId > 0;

        $payload = $activeRoleId > 0
            ? $map->forRole($activeRoleId, $school)
            : $map->forUser($user);

        return view('school.explore.index', [
            'suites' => $payload['suites'],
            'stats' => $payload['stats'],
            // Connection graph — already filtered to the modules visible in this
            // map, so the view never has to re-check entitlements.
            'connections' => $payload['connections'],
            'moduleMeta' => $payload['modules'],
            'spine' => $payload['spine'],
            // School setup state — a property of the SCHOOL, not of the selected
            // role, so it is suppressed while previewing someone else's map
            // rather than implying a teacher has unfinished setup work.
            'journey' => $isPreview ? null : $journey->forSchool($school),
            // Follows the selected role, so previewing a teacher shows a
            // teacher's jobs — the same contract as the rest of the map.
            'actions' => $isPreview
                ? $actions->forRole($activeRoleId, $school)
                : $actions->forUser($user),
            'roles' => $roles,
            'ownRoleId' => $ownRoleId,
            'activeRoleId' => $activeRoleId,
            'activeRole' => $roles->get($activeRoleId),
            'isPreview' => $isPreview,
            // ?module=fees deep-links the page open on one module, so any
            // module screen can grow a "Show connections" button later
            // without the Navigator needing to know who linked to it.
            'focusModule' => (string) $request->query('module', ''),
        ]);
    }

    /**
     * School-panel roles, keyed by id, in a stable display order.
     *
     * Read live from the Spatie table so a role created in School > Roles shows
     * up with no edit here — including roles with no curated menu layout, whose
     * map RoleMenuPayload derives from their permissions.
     *
     * @return \Illuminate\Support\Collection<int, array{id: int, name: string, label: string, icon: string}>
     */
    private function switchableRoles()
    {
        $excluded = array_map('strtolower', (array) config('erp_map.roles.exclude', []));
        $icons = (array) config('erp_map.roles.icons', []);
        $default = (string) config('erp_map.roles.icon_default', 'fas fa-user-tag');

        return Role::query()
            ->where('guard_name', 'web')
            ->orderBy('id')
            ->get()
            ->reject(fn (Role $role) => in_array(strtolower($role->name), $excluded, true))
            ->mapWithKeys(fn (Role $role) => [
                (int) $role->id => [
                    'id' => (int) $role->id,
                    'name' => $role->name,
                    // Role names are snake_case by convention but not by rule —
                    // some are already human ("Accademic Master"), so normalise
                    // rather than assume.
                    'label' => Str::title(str_replace('_', ' ', $role->name)),
                    'icon' => $icons[$role->name] ?? $default,
                ],
            ]);
    }
}
