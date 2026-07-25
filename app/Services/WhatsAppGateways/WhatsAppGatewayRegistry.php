<?php

declare(strict_types=1);

namespace App\Services\WhatsAppGateways;

/**
 * Discovers every self-describing WhatsApp provider (any class in
 * app/Services/WhatsAppGateways extending AbstractWhatsAppGateway) — the
 * WhatsApp twin of SmsGatewayRegistry. Adding a provider needs NO edit here.
 */
class WhatsAppGatewayRegistry
{
    /** @var array<string,string>|null  name => fully-qualified class */
    private static ?array $map = null;

    private const NAMESPACE = 'App\\Services\\WhatsAppGateways\\';

    /**
     * @return array<string,string>
     */
    public static function map(): array
    {
        if (self::$map !== null) {
            return self::$map;
        }

        $map = [];
        $dir = app_path('Services/WhatsAppGateways');

        foreach (glob($dir . DIRECTORY_SEPARATOR . '*Gateway.php') ?: [] as $file) {
            $base  = basename($file, '.php');
            $class = self::NAMESPACE . $base;

            if (!class_exists($class) || !is_subclass_of($class, AbstractWhatsAppGateway::class)) {
                continue;
            }

            if ((new \ReflectionClass($class))->isAbstract()) {
                continue;
            }

            $map[preg_replace('/Gateway$/', '', $base)] = $class;
        }

        return self::$map = $map;
    }

    /**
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

    public static function make(string $name, array $credentials): ?AbstractWhatsAppGateway
    {
        $class = self::classFor($name);

        return $class ? new $class($credentials) : null;
    }

    public static function schemaFor(string $name): ?array
    {
        $class = self::classFor($name);

        return $class ? $class::schema() : null;
    }
}
