<?php

namespace App\Models;

use App\Traits\BelongsToSchool;
use Illuminate\Database\Eloquent\Model;

/**
 * A school's answer to one inspection-checklist item. Templates live in config;
 * this stores status + note. Do NOT define booted() (BelongsToSchool trap).
 */
class ComplianceChecklistItem extends Model
{
    use BelongsToSchool;

    public const STATUS_DONE    = 'done';
    public const STATUS_PENDING = 'pending';
    public const STATUS_NA      = 'na';

    protected $fillable = [
        'school_id', 'checklist_key', 'item_key', 'status', 'note', 'updated_by',
    ];
}
