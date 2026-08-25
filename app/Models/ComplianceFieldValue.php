<?php

namespace App\Models;

use App\Traits\BelongsToSchool;
use Illuminate\Database\Eloquent\Model;

/**
 * EAV store for pack fields whose storage = custom (cwsn_type, minority_group,
 * tet_status, nemis_upi …). Kept separate from the admin-created
 * custom_fields/custom_field_values so pack fields keep a STABLE field_key the
 * validator and government reports rely on. Do NOT define booted() (tenant trap).
 */
class ComplianceFieldValue extends Model
{
    use BelongsToSchool;

    protected $fillable = [
        'school_id', 'applies_to', 'record_id', 'field_key', 'value',
    ];
}
