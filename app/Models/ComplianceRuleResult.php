<?php

namespace App\Models;

use App\Traits\BelongsToSchool;
use Illuminate\Database\Eloquent\Model;

/**
 * A single cached validator finding from the last run. Do NOT define booted()
 * (BelongsToSchool trap). Rows are replaced per owner-type run by the engine.
 */
class ComplianceRuleResult extends Model
{
    use BelongsToSchool;

    protected $fillable = [
        'school_id', 'applies_to', 'record_id', 'record_label', 'rule_key', 'severity', 'message', 'run_id',
        'is_waived',
    ];

    protected $casts = [
        'is_waived' => 'boolean',
    ];

    /** The accepted-exception record behind is_waived, if any. */
    public function waiver()
    {
        return $this->hasOne(ComplianceRuleWaiver::class, 'record_id', 'record_id')
            ->whereColumn('compliance_rule_waivers.rule_key', 'compliance_rule_results.rule_key')
            ->whereColumn('compliance_rule_waivers.applies_to', 'compliance_rule_results.applies_to')
            ->whereColumn('compliance_rule_waivers.school_id', 'compliance_rule_results.school_id');
    }
}
