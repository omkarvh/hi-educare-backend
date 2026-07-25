<?php

namespace App\Models\Lead;

use App\Models\SchoolClass;
use App\Traits\BelongsToSchool;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use OwenIt\Auditing\Contracts\Auditable;

/**
 * A configurable required-document rule (part of the admission checklist).
 */
class LeadDocumentRequirement extends Model implements Auditable
{
    use \OwenIt\Auditing\Auditable;
    use BelongsToSchool;

    protected $fillable = [
        'school_id',
        'name',
        'description',
        'is_required',
        'school_class_id',
        'allowed_types',
        'max_size_mb',
        'sort_order',
        'is_active',
    ];

    protected $casts = [
        'is_required' => 'boolean',
        'is_active' => 'boolean',
        'allowed_types' => 'array',
        'max_size_mb' => 'integer',
        'sort_order' => 'integer',
    ];

    public function schoolClass(): BelongsTo
    {
        return $this->belongsTo(SchoolClass::class, 'school_class_id');
    }
}
