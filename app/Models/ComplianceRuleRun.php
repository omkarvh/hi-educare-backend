<?php

namespace App\Models;

use App\Traits\BelongsToSchool;
use Illuminate\Database\Eloquent\Model;

/**
 * One validator run. Exists because compliance_rule_results stores findings
 * only — without this, a clean run is indistinguishable from no run at all.
 * Do NOT define booted() (tenant trap).
 */
class ComplianceRuleRun extends Model
{
    use BelongsToSchool;

    protected $fillable = [
        'school_id', 'applies_to', 'records_checked', 'errors', 'warnings', 'ran_by', 'ran_at',
    ];

    protected $casts = [
        'ran_at' => 'datetime',
    ];

    public function runBy()
    {
        return $this->belongsTo(User::class, 'ran_by');
    }
}
