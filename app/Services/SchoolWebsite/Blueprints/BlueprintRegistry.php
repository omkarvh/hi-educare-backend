<?php

declare(strict_types=1);

namespace App\Services\SchoolWebsite\Blueprints;

/**
 * The catalog of available site blueprints. Register a new template by adding
 * its class here — nothing else in the engine needs to change.
 */
class BlueprintRegistry
{
    /** @var array<int, class-string<SiteBlueprint>> */
    private array $blueprints = [
        HeritageBlueprint::class,
        ModernBlueprint::class,
        ElegantBlueprint::class,
    ];

    /**
     * @return array<string, SiteBlueprint> keyed by blueprint key
     */
    public function all(): array
    {
        $out = [];
        foreach ($this->blueprints as $class) {
            $bp = new $class();
            $out[$bp->key()] = $bp;
        }

        return $out;
    }

    public function find(string $key): ?SiteBlueprint
    {
        return $this->all()[$key] ?? null;
    }
}
