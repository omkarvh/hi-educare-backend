<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PayrollItem extends Model
{
    use HasFactory;
    protected $fillable = [
        'payroll_id', 'staff_id', 'basic_salary', 'total_days_in_month',
        'total_working_days', 'total_holidays', 'total_weekly_offs',
        'days_worked', 'earnings', 'deductions', 'attendance_deduction',
        'loan_emi_deduction', 'pf_deduction', 'esi_deduction', 'pt_deduction', 'tds_deduction',
        'total_earnings', 'total_deductions', 'net_salary', 'status', 'payment_date'
    ];
    protected $casts = [
        'earnings'    => 'array',
        'deductions'  => 'array',
        'days_worked' => 'decimal:2',
    ];
    public function payroll() { return $this->belongsTo(Payroll::class); }
    public function staff() { return $this->belongsTo(Staff::class); }
}