<?php

namespace App\Models;

use App\Traits\BelongsToSchool;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class LeaveType extends Model
{
    use HasFactory, BelongsToSchool;

    protected $fillable = [
        'name',
        'description',
        'is_paid',
        'default_yearly_quota',
        'enable_carry_forward',
        'max_carry_forward_days',
        'accrual_frequency',
    ];

    protected $casts = [
        'is_paid' => 'boolean',
        'enable_carry_forward' => 'boolean',
        'default_yearly_quota' => 'decimal:2',
        'max_carry_forward_days' => 'decimal:2',
    ];

    public function leaveAllocations()
    {
        return $this->hasMany(LeaveAllocation::class);
    }
}