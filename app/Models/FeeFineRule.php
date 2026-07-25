<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FeeFineRule extends Model
{
    protected $fillable = [
        'school_id',
        'fee_group_id',
        'day_range_start',
        'day_range_end',
        'fine_type',
        'fine_amount',
    ];

    public function feeGroup()
    {
        return $this->belongsTo(FeeGroup::class);
    }
}
