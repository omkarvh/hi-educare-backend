<?php

declare(strict_types=1);

namespace App\Apps\Tools\ExportHub\Sources;

/**
 * SourceRegistry — the one place exportable entities are declared.
 * Adding an entity to the Export Hub = one Source class + one line here.
 */
class SourceRegistry
{
    /** @var array<string, class-string<BaseExportSource>> */
    private const SOURCES = [
        StudentExportSource::KEY => StudentExportSource::class,
        StaffExportSource::KEY   => StaffExportSource::class,
    ];

    /** @return array<int, BaseExportSource> */
    public static function all(): array
    {
        return array_map(fn (string $class) => new $class(), array_values(self::SOURCES));
    }

    public static function get(string $key): BaseExportSource
    {
        $class = self::SOURCES[$key] ?? null;

        abort_if($class === null, 404, 'Unknown export source.');

        return new $class();
    }
}
