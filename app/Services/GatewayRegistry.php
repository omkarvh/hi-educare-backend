<?php

namespace App\Services;

use App\Services\Gateways\AbstractGateway;

/**
 * Discovers every self-describing payment gateway (any class in
 * app/Services/Gateways that extends AbstractGateway) and exposes their
 * schemas. This is the single source of truth used by:
 *
 *   - the school + superadmin credential forms   (which fields to render)
 *   - GatewayManager / PlatformGatewayManager     (how to map credentials)
 *   - WebhookController                           (signature header + verify)
 *   - Parent/Api FeeController                    (which checkout flow)
 *
 * Because it discovers classes on disk, adding a gateway needs NO edit here.
 */
class GatewayRegistry
{
    /** @var array<string,string>|null  name => fully-qualified class */
    private static ?array $map = null;

    private const NAMESPACE = 'App\\Services\\Gateways\\';
    private const DIRECTORY = null; // resolved lazily to app_path

    /**
     * Build (once per request) a map of gateway name => class for every
     * AbstractGateway subclass on disk.
     *
     * @return array<string,string>
     */
    public static function map(): array
    {
        if (self::$map !== null) {
            return self::$map;
        }

        $map = [];
        $dir = app_path('Services/Gateways');

        foreach (glob($dir . DIRECTORY_SEPARATOR . '*Gateway.php') ?: [] as $file) {
            $base  = basename($file, '.php');          // e.g. RazorpayGateway
            $class = self::NAMESPACE . $base;

            if (!class_exists($class)) {
                continue;
            }

            // Only self-describing PAYMENT gateways (excludes SMS gateways
            // and the abstract base itself).
            if (!is_subclass_of($class, AbstractGateway::class)) {
                continue;
            }

            // Skip abstract base gateways (e.g. ManualGateway) — they're shared
            // logic, not selectable providers.
            if ((new \ReflectionClass($class))->isAbstract()) {
                continue;
            }

            $name = preg_replace('/Gateway$/', '', $base); // RazorpayGateway => Razorpay
            $map[$name] = $class;
        }

        return self::$map = $map;
    }

    /**
     * All discovered gateways as name => schema.
     *
     * @return array<string,array>
     */
    public static function all(): array
    {
        $out = [];
        foreach (self::map() as $name => $class) {
            $out[$name] = $class::schema();
        }
        return $out;
    }

    /**
     * Resolve the class for a gateway name (case-insensitive).
     */
    public static function classFor(string $name): ?string
    {
        $map = self::map();

        if (isset($map[$name])) {
            return $map[$name];
        }

        // Case-insensitive fallback (webhook providers arrive lowercased).
        foreach ($map as $key => $class) {
            if (strcasecmp($key, $name) === 0) {
                return $class;
            }
        }

        return null;
    }

    /**
     * Schema for a gateway name, or null if unknown.
     */
    public static function schemaFor(string $name): ?array
    {
        $class = self::classFor($name);
        return $class ? $class::schema() : null;
    }

    /** Alias — reads clearer at call sites that only want metadata. */
    public static function metaFor(string $name): ?array
    {
        return self::schemaFor($name);
    }

    /**
     * The credential field definitions for a gateway (empty if unknown).
     *
     * @return array<int,array>
     */
    public static function fieldsFor(string $name): array
    {
        return self::schemaFor($name)['fields'] ?? [];
    }
}
