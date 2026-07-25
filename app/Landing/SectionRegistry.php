<?php

namespace App\Landing;

use App\Landing\Sections\SectionType;

/**
 * Discovers every SectionType class in app/Landing/Sections and answers
 * "what section types exist" for the picker, store() and update().
 */
final class SectionRegistry
{
    /** Picker display order for groups. */
    public const GROUP_ORDER = ['Hero', 'Content', 'Social proof', 'Conversion', 'Advanced'];

    /** @var array<string, class-string<SectionType>>|null */
    private static ?array $map = null;

    /** @return array<string, class-string<SectionType>> key => class */
    public static function all(): array
    {
        if (self::$map !== null) {
            return self::$map;
        }

        $map = [];
        foreach (glob(__DIR__ . '/Sections/*.php') ?: [] as $file) {
            $class = __NAMESPACE__ . '\\Sections\\' . basename($file, '.php');
            if (!class_exists($class)) {
                continue;
            }
            $ref = new \ReflectionClass($class);
            if ($ref->isAbstract() || !$ref->isSubclassOf(SectionType::class)) {
                continue;
            }
            $map[$class::key()] = $class;
        }
        ksort($map);

        return self::$map = $map;
    }

    /** @return array<string, array<string, class-string<SectionType>>> group => (key => class) */
    public static function grouped(): array
    {
        $grouped = array_fill_keys(self::GROUP_ORDER, []);
        foreach (self::all() as $key => $class) {
            $grouped[$class::group()][$key] = $class;
        }

        return array_filter($grouped);
    }

    /** @return class-string<SectionType>|null */
    public static function find(string $key): ?string
    {
        return self::all()[$key] ?? null;
    }

    public static function keys(): array
    {
        return array_keys(self::all());
    }
}
