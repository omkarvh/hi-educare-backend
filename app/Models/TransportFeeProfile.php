<?php

namespace App\Models;

use App\Traits\BelongsToSchool;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TransportFeeProfile extends Model
{
    use HasFactory, BelongsToSchool;

    protected $fillable = [
        'school_id',
        'fee_type_id',
        'fee_group_id',
        'billing_months',
        'session_start_date',
        'due_day_of_month',
        'auto_assign_on_route',
        'is_active',
    ];

    protected $casts = [
        'session_start_date' => 'date',
        'auto_assign_on_route' => 'boolean',
        'is_active' => 'boolean',
    ];

    public function feeType()
    {
        return $this->belongsTo(FeeType::class);
    }

    public function feeGroup()
    {
        return $this->belongsTo(FeeGroup::class);
    }

    /**
     * Check if this profile is fully configured and ready to generate fees.
     */
    public function isConfigured(): bool
    {
        return $this->is_active
            && $this->fee_type_id !== null
            && $this->fee_group_id !== null
            && $this->session_start_date !== null;
    }
}
