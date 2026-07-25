<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Services\ApiDocsCatalog;
use Illuminate\Support\Str;

/**
 * Superadmin API Documentation Center.
 *
 * Read-only: the catalog is introspected live from the router (see
 * ApiDocsCatalog) so it always matches the code that is actually deployed.
 * Besides the browse UI it exports the catalog as raw JSON, a Postman v2.1
 * collection and an OpenAPI 3.0 spec.
 */
class ApiDocsController extends Controller
{
    public function __construct(private ApiDocsCatalog $catalog)
    {
    }

    public function index()
    {
        $data = $this->catalog->build();

        return view('superadmin.api-docs', [
            'groups'     => $data['groups'],
            'stats'      => $data['stats'],
            'groupOrder' => ApiDocsCatalog::GROUPS,
            'baseUrl'    => rtrim(config('app.url'), '/'),
        ]);
    }

    public function export(string $format)
    {
        $appName = config('app.name', 'School ERP');

        // JSON_INVALID_UTF8_SUBSTITUTE: docblocks are read from source files
        // that are not guaranteed to be valid UTF-8 — never let one stray
        // byte break an export.
        $flags = JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE;

        return match ($format) {
            'json'    => response()->json($this->catalog->build(), 200, [
                'Content-Disposition' => 'attachment; filename="api-catalog.json"',
            ], $flags),
            'postman' => response()->json($this->postmanCollection($appName), 200, [
                'Content-Disposition' => 'attachment; filename="api-postman-collection.json"',
            ], $flags),
            'openapi' => response()->json($this->openApiSpec($appName), 200, [
                'Content-Disposition' => 'attachment; filename="api-openapi.json"',
            ], $flags),
            default   => abort(404),
        };
    }

    // ------------------------------------------------------------------
    // Postman v2.1
    // ------------------------------------------------------------------

    private function postmanCollection(string $appName): array
    {
        $folders = [];

        foreach ($this->catalog->build()['groups'] as $group => $endpoints) {
            $items = [];
            foreach ($endpoints as $ep) {
                foreach ($ep['methods'] as $method) {
                    $path    = preg_replace('/\{([a-zA-Z0-9_]+)\??\}/', ':$1', $ep['uri']);
                    $headers = [['key' => 'Accept', 'value' => 'application/json']];
                    if ($ep['auth']) {
                        $headers[] = ['key' => 'Authorization', 'value' => 'Bearer {{token}}'];
                    }

                    $request = [
                        'method'      => $method,
                        'header'      => $headers,
                        'url'         => [
                            'raw'  => '{{base_url}}/' . $path,
                            'host' => ['{{base_url}}'],
                            'path' => explode('/', $path),
                        ],
                        'description' => trim($ep['summary'] . "\n\n" . $ep['description']),
                    ];

                    if (in_array($method, ['POST', 'PUT', 'PATCH'], true)) {
                        $body = empty($ep['body_params'])
                            ? new \stdClass()
                            : array_fill_keys(array_keys($ep['body_params']), '');
                        $request['body'] = [
                            'mode'    => 'raw',
                            'raw'     => json_encode($body, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE),
                            'options' => ['raw' => ['language' => 'json']],
                        ];
                    }

                    $items[] = [
                        'name'    => $method . ' /' . $ep['uri'],
                        'request' => $request,
                    ];
                }
            }
            $folders[] = ['name' => $group, 'item' => $items];
        }

        return [
            'info' => [
                'name'        => $appName . ' — API',
                'description' => 'Auto-generated from the live route registry on ' . now()->toDateTimeString() . '.',
                'schema'      => 'https://schema.getpostman.com/json/collection/v2.1.0/collection.json',
            ],
            'variable' => [
                ['key' => 'base_url', 'value' => rtrim(config('app.url'), '/')],
                ['key' => 'token', 'value' => ''],
            ],
            'item' => $folders,
        ];
    }

    // ------------------------------------------------------------------
    // OpenAPI 3.0
    // ------------------------------------------------------------------

    private function openApiSpec(string $appName): array
    {
        $paths = [];

        foreach ($this->catalog->flat() as $ep) {
            $path = '/' . preg_replace('/\{([a-zA-Z0-9_]+)\?\}/', '{$1}', $ep['uri']);

            foreach ($ep['methods'] as $method) {
                $op = [
                    'tags'        => [$ep['group']],
                    'summary'     => $ep['summary'],
                    'description' => trim($ep['description'] . ($ep['module'] ? "\n\nRequires module: `{$ep['module']}`." : '') . ($ep['permission'] ? "\nRequires permission: `{$ep['permission']}`." : '')),
                    'operationId' => $ep['name'] ?: Str::slug($method . ' ' . $ep['uri'], '_'),
                    'responses'   => [
                        '200' => ['description' => 'Successful response'],
                        '401' => ['description' => 'Unauthenticated'],
                    ],
                ];

                if (!empty($ep['path_params'])) {
                    $op['parameters'] = array_map(fn ($p) => [
                        'name'     => $p,
                        'in'       => 'path',
                        'required' => true,
                        'schema'   => ['type' => 'string'],
                    ], $ep['path_params']);
                }

                if ($ep['auth']) {
                    $op['security'] = [['bearerAuth' => []]];
                }

                if (in_array($method, ['POST', 'PUT', 'PATCH'], true) && !empty($ep['body_params'])) {
                    $op['requestBody'] = [
                        'content' => [
                            'application/json' => [
                                'schema' => [
                                    'type'       => 'object',
                                    'properties' => collect($ep['body_params'])->map(fn ($rule) => [
                                        'type'        => 'string',
                                        'description' => $rule,
                                    ])->all(),
                                ],
                            ],
                        ],
                    ];
                }

                $paths[$path][strtolower($method)] = $op;
            }
        }

        return [
            'openapi' => '3.0.3',
            'info'    => [
                'title'       => $appName . ' — API',
                'version'     => 'v1',
                'description' => 'Auto-generated from the live route registry on ' . now()->toDateTimeString() . '.',
            ],
            'servers'    => [['url' => rtrim(config('app.url'), '/')]],
            'components' => [
                'securitySchemes' => [
                    'bearerAuth' => ['type' => 'http', 'scheme' => 'bearer'],
                ],
            ],
            'paths' => $paths,
        ];
    }
}
