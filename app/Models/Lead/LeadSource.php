<?php

namespace App\Models\Lead;

use App\Models\AdmissionEnquiry;
use App\Traits\BelongsToSchool;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use OwenIt\Auditing\Contracts\Auditable;

/**
 * A per-school lead source (Walk-in, Website, Referral, …).
 *
 * @see \App\Services\Lead\LeadDefaults for the seeded defaults.
 */
class LeadSource extends Model implements Auditable
{
    use \OwenIt\Auditing\Auditable;
    use BelongsToSchool;

    protected $fillable = [
        'school_id',
        'name',
        'slug',
        'category',
        'is_active',
        'sort_order',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'sort_order' => 'integer',
    ];

    /**
     * Leads (admission enquiries) attributed to this source.
     */
    public function enquiries(): HasMany
    {
        return $this->hasMany(AdmissionEnquiry::class, 'admission_source_id');
    }
}
