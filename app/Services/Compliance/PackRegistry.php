<?php

namespace App\Services\Compliance;

use App\Services\Compliance\Packs\BasePack;
use App\Services\Compliance\Packs\GenericPack;
use App\Services\Compliance\Packs\IndiaCbsePack;
use App\Services\Compliance\Packs\IndiaStatePack;
use App\Services\Compliance\Packs\KenyaCbcPack;

/**
 * The single source of truth for which Compliance Packs exist. Adding a country
 * = one pack class + one line here (same self-describing plugin pattern as the
 * gateway / export-source / SMS registries).
 */
class PackRegistry
{
    /** @var array<int, class-string<BasePack>> */
    private const PACKS = [
        IndiaCbsePack::class,
        IndiaStatePack::class,
        KenyaCbcPack::class,
        GenericPack::class,
    ];

    /** @var array<string, BasePack>|null */
    private static ?array $instances = null;

    /**
     * All packs keyed by pack key.
     *
     * @return array<string, BasePack>
     */
    public function all(): array
    {
        if (self::$instances === null) {
            self::$instances = [];
            foreach (self::PACKS as $class) {
                /** @var BasePack $pack */
                $pack = new $class();
                self::$instances[$pack->key()] = $pack;
            }
        }
        return self::$instances;
    }

    public function find(string $key): ?BasePack
    {
        return $this->all()[$key] ?? null;
    }

    public function exists(string $key): bool
    {
        return isset($this->all()[$key]);
    }

    /**
     * @param string[] $keys
     * @return BasePack[]
     */
    public function only(array $keys): array
    {
        return array_values(array_filter(
            $this->all(),
            fn (BasePack $p) => in_array($p->key(), $keys, true)
        ));
    }

    /**
     * Best-matching pack for a school's country/board — used by the onboarding
     * auto-suggest. Never returns null (GenericPack is the floor).
     */
    public function suggestFor(?string $countryCode, ?string $board): BasePack
    {
        $best = null;
        $bestScore = -1;
        foreach ($this->all() as $pack) {
            $score = $pack->matchScore($countryCode, $board);
            if ($score > $bestScore) {
                $bestScore = $score;
                $best = $pack;
            }
        }
        return $best ?? new GenericPack();
    }
}
