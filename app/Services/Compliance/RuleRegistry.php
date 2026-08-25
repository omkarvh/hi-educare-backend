<?php

namespace App\Services\Compliance;

use App\Models\School;
use App\Services\Compliance\Rules\AadhaarVerhoeffRule;
use App\Services\Compliance\Rules\BaseRule;
use App\Services\Compliance\Rules\DobAgeMismatchRule;
use App\Services\Compliance\Rules\DuplicatePenRule;
use App\Services\Compliance\Rules\InvalidIfscRule;
use App\Services\Compliance\Rules\MissingApaarRule;
use App\Services\Compliance\Rules\MissingCategoryRule;

/**
 * Registry of validation rules. Adding a rule = one class + one line here.
 * A rule only runs for a school when an installed pack enables it via
 * validatorKeys().
 */
class RuleRegistry
{
    /** @var array<int, class-string<BaseRule>> */
    private const RULES = [
        MissingApaarRule::class,
        AadhaarVerhoeffRule::class,
        DobAgeMismatchRule::class,
        DuplicatePenRule::class,
        InvalidIfscRule::class,
        MissingCategoryRule::class,
    ];

    /** @var array<string, BaseRule>|null */
    private static ?array $instances = null;

    public function __construct(private FieldLayerService $fields)
    {
    }

    /** @return array<string, BaseRule> keyed by rule key */
    public function all(): array
    {
        if (self::$instances === null) {
            self::$instances = [];
            foreach (self::RULES as $class) {
                /** @var BaseRule $rule */
                $rule = new $class();
                self::$instances[$rule->key()] = $rule;
            }
        }
        return self::$instances;
    }

    /**
     * Rules a school has enabled (via installed packs' validatorKeys), optionally
     * filtered to one owner type.
     *
     * @return BaseRule[]
     */
    public function activeFor(School $school, ?string $ownerType = null): array
    {
        $enabled = [];
        foreach ($this->fields->installedPacks($school) as $pack) {
            foreach ($pack->validatorKeys() as $key) {
                $enabled[$key] = true;
            }
        }

        $out = [];
        foreach ($this->all() as $key => $rule) {
            if (!isset($enabled[$key])) {
                continue;
            }
            if ($ownerType && $rule->appliesTo() !== $ownerType) {
                continue;
            }
            $out[] = $rule;
        }
        return $out;
    }
}
