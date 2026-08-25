<?php

namespace App\Models;

use App\Traits\BelongsToSchool;
use Illuminate\Database\Eloquent\Model;

/**
 * An accepted exception to a validator finding, with a written reason and who
 * signed it off. Survives re-validation (compliance_rule_results is rewritten
 * on every run). Do NOT define booted() (tenant trap).
 */
class ComplianceRuleWaiver extends Model
{
    use BelongsToSchool;

    protected $fillable = [
        'school_id', 'applies_to', 'record_id', 'rule_key',
        'reason', 'waived_by', 'waived_at', 'expires_on',
    ];

    protected $casts = [
        'waived_at'  => 'datetime',
        'expires_on' => 'date',
    ];

    public function waivedBy()
    {
        return $this->belongsTo(User::class, 'waived_by');
    }

    /** A waiver past its review date no longer suppresses the finding. */
    public function isActive(): bool
    {
        return $this->expires_on === null || !$this->expires_on->isPast();
    }

    public function scopeActive($query)
    {
        return $query->where(fn ($q) => $q->whereNull('expires_on')->orWhereDate('expires_on', '>=', now()->toDateString()));
    }
}
