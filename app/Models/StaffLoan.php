<?php

declare(strict_types=1);

namespace App\Models;

use App\Traits\BelongsToSchool;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class StaffLoan extends Model
{
    use HasFactory, BelongsToSchool;

    protected $fillable = [
        'school_id',
        'staff_id',
        'loan_amount',
        'interest_rate',
        'repayment_term_months',
        'monthly_emi',
        'remaining_balance',
        'status',
        'reason',
        'approved_by',
        'disbursed_at',
        'closed_at',
    ];

    protected $casts = [
        'loan_amount' => 'decimal:2',
        'interest_rate' => 'decimal:2',
        'monthly_emi' => 'decimal:2',
        'remaining_balance' => 'decimal:2',
        'disbursed_at' => 'datetime',
        'closed_at' => 'datetime',
    ];

    public function staff()
    {
        return $this->belongsTo(Staff::class);
    }

    public function approvedBy()
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function repayments()
    {
        return $this->hasMany(StaffLoanRepayment::class);
    }
}
