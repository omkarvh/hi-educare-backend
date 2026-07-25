<?php

namespace App\Services;

use Illuminate\Routing\Route as RoutingRoute;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;

/**
 * Builds a live catalog of every registered API endpoint (uri starts with
 * "api/") by introspecting the router. Nothing is hand-maintained: method,
 * middleware chain, auth requirement, module gate, permission gate, the
 * controller docblock summary and (best-effort) the validated body fields
 * are all derived from the code itself, so the docs can never go stale.
 *
 * Used by the superadmin API Documentation Center (browse UI + Postman /
 * OpenAPI / JSON exports).
 */
class ApiDocsCatalog
{
    /** Display order of the endpoint groups. */
    public const GROUPS = [
        'Auth & Core',
        'Parent App',
        'Staff App',
        'Driver App',
        'Camera Agent',
        'Webhooks',
        'Other',
    ];

    /**
     * @return array{groups: array<string, array<int, array>>, stats: array}
     */
    public function build(): array
    {
        $endpoints = [];

        foreach (Route::getRoutes() as $route) {
            /** @var RoutingRoute $route */
            $uri = $route->uri();
            if (!str_starts_with($uri, 'api/')) {
                continue;
            }

            $methods = array_values(array_diff($route->methods(), ['HEAD', 'OPTIONS']));
            if (empty($methods)) {
                continue;
            }

            $middleware = $this->normalizeMiddleware($route);
            $doc        = $this->describeAction($route);

            $group = $this->classify($uri);

            $endpoint = [
                'methods'     => $methods,
                'uri'         => $uri,
                'name'        => $route->getName(),
                'group'       => $group,
                'subgroup'    => $this->subgroup($uri, $group),
                'summary'     => $doc['summary'] ?: $this->humanize($route, $uri),
                'description' => $doc['description'],
                'controller'  => $doc['controller'],
                'middleware'  => $middleware,
                'auth'        => in_array('auth:sanctum', $middleware, true),
                'roles'       => $this->extractRoles($middleware),
                'module'      => $this->extractParam($middleware, 'module:'),
                'permission'  => $this->extractParam($middleware, 'permission:'),
                'path_params' => $this->pathParams($uri),
                'body_params' => $doc['body_params'],
            ];

            $endpoint['curl'] = $this->curlExample($endpoint);
            $endpoints[]      = $endpoint;
        }

        // Stable order: group display order, then URI, then method.
        usort($endpoints, function ($a, $b) {
            $ga = array_search($a['group'], self::GROUPS, true);
            $gb = array_search($b['group'], self::GROUPS, true);
            return [$ga, $a['uri'], $a['methods'][0]] <=> [$gb, $b['uri'], $b['methods'][0]];
        });

        $groups = [];
        foreach ($endpoints as $ep) {
            $groups[$ep['group']][] = $ep;
        }

        return [
            'groups' => $groups,
            'stats'  => [
                'total'        => count($endpoints),
                'public'       => count(array_filter($endpoints, fn ($e) => !$e['auth'])),
                'auth'         => count(array_filter($endpoints, fn ($e) => $e['auth'])),
                'module_gated' => count(array_filter($endpoints, fn ($e) => $e['module'] !== null)),
                'permissioned' => count(array_filter($endpoints, fn ($e) => $e['permission'] !== null)),
                'groups'       => count($groups),
            ],
        ];
    }

    /** Flat list (no grouping) — used by the exporters. */
    public function flat(): array
    {
        return collect($this->build()['groups'])->flatten(1)->all();
    }

    // ------------------------------------------------------------------
    // Classification & extraction helpers
    // ------------------------------------------------------------------

    private function classify(string $uri): string
    {
        return match (true) {
            str_starts_with($uri, 'api/v1/parent')    => 'Parent App',
            str_starts_with($uri, 'api/v1/staff')     => 'Staff App',
            str_starts_with($uri, 'api/v1/driver')    => 'Driver App',
            str_starts_with($uri, 'api/v1/agent')     => 'Camera Agent',
            str_starts_with($uri, 'api/v1/biometric') => 'Webhooks',
            str_starts_with($uri, 'api/v1')           => 'Auth & Core',
            default                                   => 'Other',
        };
    }

    /**
     * Feature bucket inside a group, taken from the first path segment after
     * the group prefix (api/v1/parent/fees/... → "Fees"). Used by the docs UI
     * to render sub-dividers so long endpoint lists stay scannable.
     */
    private function subgroup(string $uri, string $group): string
    {
        $prefixes = [
            'Parent App'   => 'api/v1/parent',
            'Staff App'    => 'api/v1/staff',
            'Driver App'   => 'api/v1/driver',
            'Camera Agent' => 'api/v1/agent',
            'Webhooks'     => 'api/v1',
            'Auth & Core'  => 'api/v1',
            'Other'        => 'api',
        ];

        $rest = trim(Str::after($uri, $prefixes[$group] ?? 'api'), '/');
        $seg  = explode('/', $rest)[0] ?? '';

        if ($seg === '' || str_starts_with($seg, '{')) {
            return 'General';
        }

        $acronyms = ['hr', 'osm', 'ptm', 'cbc', 'ai', 'fcm', 'otp', 'sms', 'kb'];

        return collect(explode(' ', str_replace('-', ' ', $seg)))
            ->map(fn ($w) => in_array($w, $acronyms, true) ? strtoupper($w) : ucfirst($w))
            ->implode(' ');
    }

    private function normalizeMiddleware(RoutingRoute $route): array
    {
        try {
            $mw = $route->gatherMiddleware();
        } catch (\Throwable) {
            $mw = $route->middleware();
        }

        // Class names (from middleware groups) → keep readable basename.
        // Inline Closure middleware can't be named — label it as such.
        return array_values(array_unique(array_map(function ($m) {
            if (!is_string($m)) {
                return $m instanceof \Closure ? 'closure' : class_basename($m);
            }
            if (str_contains($m, '\\')) {
                return class_basename(explode(':', $m)[0]);
            }
            return $m;
        }, $mw)));
    }

    private function extractRoles(array $middleware): array
    {
        $roles = [];
        if (in_array('role.parent', $middleware, true)) $roles[] = 'parent / student';
        if (in_array('role.staff', $middleware, true))  $roles[] = 'staff';
        return $roles;
    }

    private function extractParam(array $middleware, string $prefix): ?string
    {
        foreach ($middleware as $m) {
            if (str_starts_with($m, $prefix)) {
                return substr($m, strlen($prefix));
            }
        }
        return null;
    }

    private function pathParams(string $uri): array
    {
        preg_match_all('/\{([a-zA-Z0-9_]+)\??\}/', $uri, $m);
        return $m[1] ?? [];
    }

    // ------------------------------------------------------------------
    // Reflection: docblock summary + validated body fields
    // ------------------------------------------------------------------

    private function describeAction(RoutingRoute $route): array
    {
        $result = ['summary' => '', 'description' => '', 'controller' => null, 'body_params' => []];

        $action = $route->getActionName();
        if (!str_contains($action, '@')) {
            $result['controller'] = 'Closure (routes file)';
            return $result;
        }

        [$class, $method] = explode('@', $action, 2);
        $result['controller'] = class_basename($class) . '@' . $method;

        try {
            if (!class_exists($class) || !method_exists($class, $method)) {
                return $result;
            }
            $ref = new \ReflectionMethod($class, $method);

            // Docblock → summary (first sentence) + rest as description.
            if ($doc = $ref->getDocComment()) {
                $lines = [];
                foreach (preg_split('/\R/', $doc) as $line) {
                    $line = trim($line, " \t/*");
                    if ($line === '' || str_starts_with($line, '@')) {
                        if (str_starts_with($line, '@')) break;
                        if (!empty($lines)) $lines[] = '';
                        continue;
                    }
                    $lines[] = $line;
                }
                $text = trim(implode(' ', $lines));
                $text = preg_replace('/\s+/', ' ', $text);
                if ($text !== '') {
                    if (preg_match('/^(.*?[.!?])(\s+|$)/', $text, $m)) {
                        $result['summary']     = trim($m[1]);
                        $result['description'] = trim(substr($text, strlen($m[0])));
                    } else {
                        $result['summary'] = $text;
                    }
                }
            }

            $result['body_params'] = $this->detectValidatedFields($ref);
        } catch (\Throwable) {
            // Docs must never break because a controller can't be reflected.
        }

        return $result;
    }

    /**
     * Best-effort scan of the action's source for its first validate() /
     * Validator::make() call, returning field => rule pairs. Detection only —
     * complex rule arrays are reported as the field name with a generic note.
     */
    private function detectValidatedFields(\ReflectionMethod $ref): array
    {
        try {
            $file = $ref->getFileName();
            if (!$file || !is_readable($file)) {
                return [];
            }
            $lines = file($file);
            $src   = implode('', array_slice($lines, $ref->getStartLine() - 1, $ref->getEndLine() - $ref->getStartLine() + 1));

            if (!preg_match('/(?:->\s*validate|Validator::make)\s*\(\s*(?:\$\w+\s*,\s*)?\[(.*?)\]\s*[,)]/s', $src, $m)) {
                return [];
            }

            $fields = [];
            // 'field' => 'rule|string'
            preg_match_all('/[\'"]([a-zA-Z0-9_.\*]+)[\'"]\s*=>\s*([\'"])((?:(?!\2).)*)\2/s', $m[1], $pairs, PREG_SET_ORDER);
            foreach ($pairs as $p) {
                $fields[$p[1]] = $p[3];
            }
            // 'field' => [ ... ]  (array rules — record field name only)
            preg_match_all('/[\'"]([a-zA-Z0-9_.\*]+)[\'"]\s*=>\s*\[/s', $m[1], $arr, PREG_SET_ORDER);
            foreach ($arr as $p) {
                $fields[$p[1]] ??= 'see controller';
            }
            return $fields;
        } catch (\Throwable) {
            return [];
        }
    }

    private function humanize(RoutingRoute $route, string $uri): string
    {
        $action = $route->getActionName();
        $method = str_contains($action, '@') ? Str::afterLast($action, '@') : 'endpoint';
        $verbs  = [
            'index' => 'List', 'show' => 'Get', 'store' => 'Create',
            'update' => 'Update', 'destroy' => 'Delete',
        ];
        $subject = Str::of($uri)->replaceMatches('/\{[^}]+\}/', '')->explode('/')
            ->filter(fn ($s) => $s !== '' && !in_array($s, ['api', 'v1'], true))
            ->map(fn ($s) => str_replace('-', ' ', $s))->implode(' ');

        $verb = $verbs[$method] ?? Str::of($method)->snake(' ')->ucfirst();
        return trim($verb . ' ' . $subject);
    }

    // ------------------------------------------------------------------
    // Sample request
    // ------------------------------------------------------------------

    private function curlExample(array $ep): string
    {
        $base   = rtrim(config('app.url'), '/');
        $method = $ep['methods'][0];
        $url    = $base . '/' . preg_replace('/\{([a-zA-Z0-9_]+)\??\}/', '<$1>', $ep['uri']);

        $parts = ["curl -X {$method} \"{$url}\""];
        $parts[] = '  -H "Accept: application/json"';
        if ($ep['auth']) {
            $parts[] = '  -H "Authorization: Bearer <token>"';
        }
        if (in_array($method, ['POST', 'PUT', 'PATCH'], true)) {
            $parts[] = '  -H "Content-Type: application/json"';
            $body = empty($ep['body_params'])
                ? '{}'
                : json_encode(array_fill_keys(array_keys($ep['body_params']), ''), JSON_UNESCAPED_SLASHES);
            $parts[] = "  -d '" . $body . "'";
        }
        return implode(" \\\n", $parts);
    }
}
