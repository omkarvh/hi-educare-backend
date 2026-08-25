<?php

namespace App\Models;

use App\Traits\BelongsToSchool;
use Illuminate\Database\Eloquent\Model;

/**
 * A school's institutional compliance profile (UDISE+/SARAS/OASIS/SQAAF).
 * One row per school. Do NOT define booted() — it would shadow BelongsToSchool's
 * booted() and kill SchoolScope + auto school_id (cross-tenant leak).
 */
class ComplianceProfile extends Model
{
    use BelongsToSchool;

    protected $table = 'school_compliance_profiles';

    protected $fillable = [
        'school_id',
        'udise_code', 'recognition_no', 'recognition_date', 'management_type',
        'school_category', 'board', 'mediums', 'minority_group', 'established_year',
        'society_name', 'society_reg_no', 'trust_name',
        'affiliation_no', 'affiliation_valid_from', 'affiliation_valid_to', 'affiliation_category',
        'infra', 'sqaaf', 'extra',
    ];

    protected $casts = [
        'recognition_date'       => 'date',
        'affiliation_valid_from' => 'date',
        'affiliation_valid_to'   => 'date',
        'mediums'                => 'array',
        'infra'                  => 'array',
        'sqaaf'                  => 'array',
        'extra'                  => 'array',
    ];
}
