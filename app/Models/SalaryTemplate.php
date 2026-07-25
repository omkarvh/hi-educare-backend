<?php

namespace App\Models;

use App\Traits\BelongsToSchool;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SalaryTemplate extends Model
{
    use HasFactory, BelongsToSchool;

    protected $fillable = [
        'name',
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
}
