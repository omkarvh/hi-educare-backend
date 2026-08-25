<?php

namespace App\Models;

use App\Traits\BelongsToSchool;
use Illuminate\Database\Eloquent\Model;

/**
 * A per-school override for a single compliance/core field: show/hide, require or
 * relabel. Keyed by (applies_to, field_key) where field_key is a pack field key
 * OR an existing core column name (caste, is_bpl, …). A null flag means "fall
 * back to the pack/default". Do NOT define booted() (BelongsToSchool trap).
 */
class SchoolFieldOverride extends Model
{
    use BelongsToSchool;

    protected $fillable = [
        'school_id',
        'applies_to',
        'field_key',
        'visible',
        'required',
        'label_override',
    ];

    protected $casts = [
        'visible'  => 'boolean',
        'required' => 'boolean',
    ];
}
