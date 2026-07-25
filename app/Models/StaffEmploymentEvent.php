<?php

namespace App\Models;

use App\Traits\BelongsToSchool;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class StaffEmploymentEvent extends Model
{
    use HasFactory, BelongsToSchool;

    protected $fillable = [
        'school_id',
        'staff_id',
        'event_type',
        'effective_date',
        'from_designation',
        'to_designation',
        'from_department',
        'to_department',
        'from_salary',
        'to_salary',
        'salary_template_id',
        'reason',
        'order_reference',
        'document_path',
        'approved_by',
        'created_by',
    ];

    protected $casts = [
        'effective_date' => 'date',
        'from_salary' => 'decimal:2',
        'to_salary' => 'decimal:2',
    ];

    public const TYPES = [
        'promotion'       => 'Promotion',
        'transfer'        => 'Transfer',
        'demotion'        => 'Demotion',
        'salary_revision' => 'Salary Revision',
        'confirmation'    => 'Confirmation',
        'deputation'      => 'Deputation',
    ];

    public function staff()
    {
        return $this->belongsTo(Staff::class);
    }

    public function salaryTemplate()
    {
        return $this->belongsTo(SalaryTemplate::class);
    }

    public function approvedBy()
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function createdBy()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function getTypeLabelAttribute(): string
    {
        return self::TYPES[$this->event_type] ?? ucfirst(str_replace('_', ' ', $this->event_type));
    }
}
