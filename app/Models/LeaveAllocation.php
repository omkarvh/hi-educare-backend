<?php

declare(strict_types=1);

namespace App\Models;

use App\Traits\BelongsToSchool;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class LeaveAllocation extends Model
{
    use HasFactory, BelongsToSchool;

    protected $fillable = [
        'school_id',
        'academic_session_id',
        'staff_id',
        'leave_type_id',
        'allocated_days',
        'carried_forward_days',
        'used_days',
        'pending_approval_days',
    ];

    protected $casts = [
        'allocated_days' => 'decimal:2',
        'carried_forward_days' => 'decimal:2',
        'used_days' => 'decimal:2',
        'pending_approval_days' => 'decimal:2',
    ];

    public function academicSession()
    {
        return $this->belongsTo(AcademicSession::class);
    }

    public function staff()
    {
        return $this->belongsTo(Staff::class);
    }

    public function leaveType()
    {
        return $this->belongsTo(LeaveType::class);
    }
}
