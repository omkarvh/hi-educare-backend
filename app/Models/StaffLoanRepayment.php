<?php

declare(strict_types=1);

namespace App\Models;

use App\Traits\BelongsToSchool;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class StaffLoanRepayment extends Model
{
    use HasFactory, BelongsToSchool;

    protected $fillable = [
        'school_id',
        'staff_loan_id',
        'payroll_item_id',
        'amount_paid',
        'payment_date',
        'payment_method',
        'remarks',
    ];

    protected $casts = [
        'amount_paid' => 'decimal:2',
        'payment_date' => 'date',
    ];

    public function staffLoan()
    {
        return $this->belongsTo(StaffLoan::class);
    }

    public function payrollItem()
    {
        return $this->belongsTo(PayrollItem::class);
    }
}
