<?php

namespace App\Models;

use App\Traits\BelongsToSchool;
use Illuminate\Database\Eloquent\Model;

/**
 * A single entry in a staff member's service book — join, confirmation,
 * promotion, transfer, increment, training or exit. The HR module only kept a
 * current snapshot; this makes the whole service history auditable for
 * inspections. Do NOT define booted() (BelongsToSchool trap).
 */
class StaffServiceEvent extends Model
{
    use BelongsToSchool;

    public const TYPES = [
        'join'         => 'Joining',
        'confirmation' => 'Confirmation',
        'promotion'    => 'Promotion',
        'transfer'     => 'Transfer',
        'increment'    => 'Increment',
        'training'     => 'Training',
        'exit'         => 'Exit',
        'other'        => 'Other',
    ];

    protected $fillable = [
        'school_id', 'staff_id', 'event_type', 'effective_date', 'title', 'details', 'meta', 'created_by',
    ];

    protected $casts = [
        'effective_date' => 'date',
        'meta'           => 'array',
    ];

    public function staff()
    {
        return $this->belongsTo(Staff::class);
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
