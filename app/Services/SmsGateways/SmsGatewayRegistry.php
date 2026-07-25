<?php

declare(strict_types=1);

namespace App\Services\SmsGateways;

/**
 * Discovers every self-describing SMS gateway (any class in
 * app/Services/SmsGateways that extends AbstractSmsGateway) and exposes
 * their schemas — the SMS twin of the payment side's GatewayRegistry.
 *
 * Single source of truth for:
 *   - the superadmin credential forms  (which fields to render)
 *   - SmsGatewayManager               (name → class resolution)
 *   - SmsGatewayController            (validation + test sends)
 *
 * Because it discovers classes on disk, adding a gateway needs NO edit here.
 */
class SmsGatewayRegistry
{
    /** @var array<string,string>|null  name => fully-qualified class */
    private static ?array $map = null;

    private const NAMESPACE = 'App\\Services\\SmsGateways\\';

    /**
     * Build (once per request) a map of gateway name => class.
     *
     * @return array<string,string>
     */
    public static function map(): array
    {
        if (self::$map !== null) {
            return self::$map;
        }

        $map = [];
        $dir = app_path('Services/SmsGateways');

        foreach (glob($dir . DIRECTORY_SEPARATOR . '*Gateway.php') ?: [] as $file) {
            $base  = basename($file, '.php');           // e.g. TwilioGateway
            $class = self::NAMESPACE . $base;

            if (!class_exists($class) || !is_subclass_of($class, AbstractSmsGateway::class)) {
                continue;
            }

            if ((new \ReflectionClass($class))->isAbstract()) {
                continue;
            }

            $name = preg_replace('/Gateway$/', '', $base); // TwilioGateway => Twilio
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
     * Resolve the class for a gateway name (case-insensitive — rows created
     * by hand may not match the class casing exactly).
     */
    public static function classFor(string $name): ?string
    {
        $map = self::map();

        if (isset($map[$name])) {
            return $map[$name];
        }

        foreach ($map as $key => $class) {
            if (strcasecmp($key, $name) === 0) {
                return $class;
            }
        }

        return null;
    }

    /**
     * Instantiate a gateway by name with the given credentials.
     */
    public static function make(string $name, array $credentials): ?AbstractSmsGateway
    {
        $class = self::classFor($name);

        return $class ? new $class($credentials) : null;
    }

    /**
     * Schema for a gateway name, or null if unknown.
     */
    public static function schemaFor(string $name): ?array
    {
        $class = self::classFor($name);

        return $class ? $class::schema() : null;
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
