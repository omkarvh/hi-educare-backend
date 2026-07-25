<?php

namespace App\Models;

use App\Traits\BelongsToSchool;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class StaffSalary extends Model
{
    use HasFactory, BelongsToSchool;

    protected $fillable = [
        'staff_id',
        'salary_template_id',
        'basic_salary',
        'earnings',
        'deductions',
        'enable_pf',
        'pf_rate_percentage',
        'enable_esi',
        'esi_rate_percentage',
        'enable_pt',
        'pt_state',
        'pt_amount',
        'enable_tds',
        'tds_deduction_amount'
    ];

    // This tells Laravel to automatically convert the JSON columns to/from arrays
    protected $casts = [
        'earnings' => 'array',
        'deductions' => 'array',
        'enable_pf' => 'boolean',
        'enable_esi' => 'boolean',
        'enable_pt' => 'boolean',
        'enable_tds' => 'boolean',
        'pf_rate_percentage' => 'decimal:2',
        'esi_rate_percentage' => 'decimal:2',
        'pt_amount' => 'decimal:2',
        'tds_deduction_amount' => 'decimal:2'
    ];

    public function staff()
    {
        return $this->belongsTo(Staff::class);
    }

    public function salaryTemplate()
    {
        return $this->belongsTo(SalaryTemplate::class);
    }
}