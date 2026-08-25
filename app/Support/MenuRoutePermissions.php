<?php

namespace App\Support;

use Illuminate\Support\Facades\Route;

/**
 * Maps a route NAME to the permission(s) that route is gated on.
 *
 * The school panel gates its routes with `permission:` (Spatie) / `can:`
 * middleware — see routes/school.php. Master menu items only store a route
 * name, never a permission, so this is the only way to ask "may this role
 * reach the screen behind this menu item?".
 *
 * Used by RoleMenuPayload to derive a sidebar for a role that has no rows in
 * role_menu_structure (a brand-new role created from School > Roles, which the
 * superadmin Menu Builder has never been pointed at). Without it such a role
 * gets an empty sidebar no matter how many permissions it holds.
 *
 * The route table is static per deploy, so the map is built once per request.
 */
class MenuRoutePermissions
{
    /**
     * Menu routes that carry no `permission:` middleware AND are safe for any
     * staff member — self-service or read-only screens.
     *
     * A route with no middleware gate is NOT automatically safe: several school
     * screens (transactions, staff directory, broadcasts, admission settings,
     * appraisals) authorize inside the controller instead, so the route table
     * says "open" while the screen itself 403s. On the derived-menu path we
     * therefore deny ungated routes by default and opt these few back in.
     *
     * @var list<string>
     */
    private const UNGATED_ALLOWLIST = [
        'school.my-profile',
        'school.apps.index',
        'school.messages.index',
        // NOT school.loans.index — BuildMenuListener already adds "My Loans &
        // Advances" statically for anyone with a staff record, and the master
        // menu item labels it "Manage Staff Loans", which reads as an admin screen.
        'school.knowledge-base.articles.index',
        'school.knowledge-base.chatbot.index',
    ];

    /** @var array<string, list<string>>|null route name => required permissions (OR) */
    private static ?array $map = null;

    /**
     * @return array<string, list<string>> Empty list = the route carries no
     *                                     permission gate at all.
     */
    public static function map(): array
    {
        if (self::$map !== null) {
            return self::$map;
        }

        $map = [];

        foreach (Route::getRoutes() as $route) {
            $name = $route->getName();
            if (!$name) {
                continue;
            }

            $permissions = [];

            // gatherMiddleware() includes middleware inherited from enclosing
            // groups, which is where most `permission:` gates are declared.
            foreach ($route->gatherMiddleware() as $middleware) {
                if (!is_string($middleware)) {
                    continue;
                }

                foreach (['permission:', 'can:'] as $prefix) {
                    if (!str_starts_with($middleware, $prefix)) {
                        continue;
                    }

                    // `can:ability,model` — only the ability matters here.
                    $argument = explode(',', substr($middleware, strlen($prefix)))[0];

                    // Spatie treats a pipe-separated list as OR.
                    foreach (explode('|', $argument) as $permission) {
                        $permission = trim($permission);
                        if ($permission !== '') {
                            $permissions[$permission] = true;
                        }
                    }
                }
            }

            $map[$name] = array_keys($permissions);
        }

        return self::$map = $map;
    }

    /**
     * True if a role holding $held may reach $routeName.
     *
     * An unknown route name is treated as NOT allowed: a menu item pointing at
     * a route that no longer exists would blow up route() during rendering.
     * An ungated route is allowed only via UNGATED_ALLOWLIST.
     *
     * @param list<string> $held Permission names the role has.
     */
    public static function allows(?string $routeName, array $held): bool
    {
        if (!$routeName) {
            return false;
        }

        $map = self::map();

        if (!array_key_exists($routeName, $map)) {
            return false;
        }

        $required = $map[$routeName];

        if (empty($required)) {
            return in_array($routeName, self::UNGATED_ALLOWLIST, true);
        }

        return (bool) array_intersect($required, $held);
    }

    /** Test seam — forget the memoised map. */
    public static function flush(): void
    {
        self::$map = null;
    }
}
