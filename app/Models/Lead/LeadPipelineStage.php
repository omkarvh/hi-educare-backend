<?php

namespace App\Models\Lead;

use App\Models\AdmissionEnquiry;
use App\Traits\BelongsToSchool;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use OwenIt\Auditing\Contracts\Auditable;

/**
 * A configurable pipeline stage. Schools customise the name/order/colour; the
 * fixed `kind` carries the system semantics the module logic keys off.
 *
 * @see \App\Services\Lead\LeadDefaults for the seeded default funnel.
 */
class LeadPipelineStage extends Model implements Auditable
{
    use \OwenIt\Auditing\Auditable;
    use BelongsToSchool;

    /** System stage semantics — fixed vocabulary (the enum on the table). */
    public const KIND_LEAD = 'lead';
    public const KIND_CONTACT = 'contact';
    public const KIND_APPLICATION = 'application';
    public const KIND_DOCUMENTS = 'documents';
    public const KIND_ENTRANCE = 'entrance';
    public const KIND_COUNSELLING = 'counselling';
    public const KIND_OFFER = 'offer';
    public const KIND_WON = 'won';
    public const KIND_LOST = 'lost';

    protected $fillable = [
        'school_id',
        'name',
        'slug',
        'kind',
        'sort_order',
        'color',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'sort_order' => 'integer',
    ];

    /**
     * Leads currently sitting on this stage.
     */
    public function enquiries(): HasMany
    {
        return $this->hasMany(AdmissionEnquiry::class, 'pipeline_stage_id');
    }

    /** The stage that unlocks the Convert-to-Student action. */
    public function isWon(): bool
    {
        return $this->kind === self::KIND_WON;
    }

    /** A terminal "did not convert" stage. */
    public function isLost(): bool
    {
        return $this->kind === self::KIND_LOST;
    }
}
