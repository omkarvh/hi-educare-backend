<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\School;
use Illuminate\Support\Facades\Route;

/**
 * The parent app's capability map: which feature modules the app may show tiles for.
 *
 * WHY THIS EXISTS
 * ---------------
 * The parent API enforces module entitlement with `->middleware('module:x')`
 * ({@see \App\Http\Middleware\CheckModuleAccess}), but the app used to be told about
 * only four of those gates — the list in DashboardController was hand-typed and had
 * drifted far behind the routes. Ten tiles were therefore rendered for schools that
 * cannot serve them; tapping one returned 403 with the message "This feature is not
 * included in your current subscription plan", which the app surfaces verbatim. That
 * leaked the school's commercial status to parents.
 *
 * The fix is not a bigger hand-typed list — that would drift again the first time
 * somebody adds a gate. The keys are DERIVED FROM THE ROUTE TABLE, so adding
 * `->middleware('module:foo')` to any parent route automatically teaches the app
 * about `foo`. {@see \Tests\Unit\ParentAppCapabilitiesTest} fails if the two ever
 * disagree.
 *
 * WHAT THIS IS NOT
 * ----------------
 * Not a menu. The app owns its own catalogue of tiles and routes (they are
 * compile-time `GoRoute`s), and this service only answers "may this school's parents
 * use module X". See backend-web/docs/gaps/parent-app-home-navigation-plan.md §2 for
 * why a server-driven menu was considered and rejected.
 */
class ParentAppCapabilities
{
    /**
     * URI prefix of the parent API group (routes/api_v1.php mounts api_v1 under
     * `api/v1`, and the parent group adds `parent`). Filtering on the URI rather
     * than the route name is deliberate: most routes in that group have no
     * individual ->name(), so their names are not unique.
     */
    public const ROUTE_PREFIX = 'api/v1/parent';

    /**
     * Memoised for the request. The route table is static per deploy, so this walks
     * the collection once and never again within a request.
     *
     * @var list<string>|null
     */
    private static ?array $gatedKeys = null;

    /**
     * Every module key the parent API actually gates on, sorted and unique.
     *
     * @return list<string>
     */
    public function gatedModuleKeys(): array
    {
        if (self::$gatedKeys !== null) {
            return self::$gatedKeys;
        }

        $keys = [];

        foreach (Route::getRoutes() as $route) {
            if (!str_starts_with($route->uri(), self::ROUTE_PREFIX)) {
                continue;
            }

            // gatherMiddleware() includes middleware inherited from enclosing
            // groups, which is where every `module:` gate in this file is declared.
            foreach ($route->gatherMiddleware() as $middleware) {
                if (!is_string($middleware) || !str_starts_with($middleware, 'module:')) {
                    continue;
                }

                // CheckModuleAccess::handle() takes exactly one key, so there is
                // never a comma-separated list to split here.
                $key = substr($middleware, strlen('module:'));
                if ($key !== '') {
                    $keys[$key] = true;
                }
            }
        }

        $keys = array_keys($keys);
        sort($keys);

        return self::$gatedKeys = $keys;
    }

    /**
     * The capability map returned to the app: one boolean per gated module.
     *
     * Two layers, both resolved by the model so nothing re-implements them:
     *   1. entitlement — plan features, superadmin restrictions, school-wide module
     *      switches (School::isModuleEnabled), and
     *   2. the school's per-audience choice to hide something from parents only
     *      (School::isParentFeatureVisible), which can subtract but never add.
     *
     * Tiles whose routes carry no gate (fees, attendance, notices, profile…) are
     * absent from this map by design and are always shown.
     *
     * @return array<string, bool>
     */
    public function forSchool(School $school): array
    {
        $map = [];

        foreach ($this->gatedModuleKeys() as $key) {
            $map[$key] = $school->isParentFeatureVisible($key);
        }

        return $map;
    }

    /**
     * Test seam — drops the memoised key list so a test can register routes and
     * re-derive. Not used in application code.
     */
    public static function flush(): void
    {
        self::$gatedKeys = null;
    }
}
