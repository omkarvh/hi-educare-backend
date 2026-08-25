<?php

namespace App\Services\Compliance\Rules;

use Illuminate\Database\Eloquent\Model;

/**
 * A single deterministic validation rule (same self-describing plugin pattern as
 * packs / gateways / export sources). A pack enables rules via validatorKeys();
 * the ComplianceRuleEngine runs the enabled+registered rules over every record.
 *
 * The "AI" layer (later phase) explains/suggests fixes on top of these findings
 * — it never replaces the deterministic result.
 */
abstract class BaseRule
{
    public const SEVERITY_ERROR   = 'error';
    public const SEVERITY_WARNING = 'warning';

    /** Stable key — matches BasePack::validatorKeys() entries. */
    abstract public function key(): string;

    abstract public function label(): string;

    /** student | staff | school */
    abstract public function appliesTo(): string;

    public function severity(): string
    {
        return self::SEVERITY_WARNING;
    }

    /**
     * Inspect one record. Return a human message when the rule is VIOLATED, or
     * null when the record passes. $ctx carries engine-precomputed data (e.g.
     * duplicate counts) so rules stay O(1) per record.
     */
    abstract public function check(Model $record, array $ctx): ?string;
}
