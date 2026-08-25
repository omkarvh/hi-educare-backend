<?php

namespace App\Models\Lead;

use App\Traits\BelongsToSchool;
use Illuminate\Database\Eloquent\Model;
use OwenIt\Auditing\Contracts\Auditable;

/**
 * A school's override of one application field's parent-facing behaviour.
 *
 * Absence means "use the catalogue default" — see the migration for why this is
 * an overrides table rather than a mirror of ApplicationSchema.
 *
 * @see \App\Support\Lead\ApplicationSchema::surfaceSections()
 */
class LeadApplicationField extends Model implements Auditable
{
    use \OwenIt\Auditing\Auditable;
    use BelongsToSchool;

    protected $fillable = [
        'school_id',
        'field_key',
        'show_on_public',
        'is_required',
    ];

    protected $casts = [
        'show_on_public' => 'boolean',
        'is_required' => 'boolean',
    ];
}
