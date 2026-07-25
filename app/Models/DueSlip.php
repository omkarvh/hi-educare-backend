<?php

namespace App\Models;

use App\Traits\BelongsToSchool;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DueSlip extends Model
{
    use HasFactory, BelongsToSchool;

    protected $fillable = [
        'slip_number',
        'slip_code',
        'student_id',
        'month',
        'previous_due',
        'current_month_total',
        'total_balance_due',
    ];

    protected $casts = [
        'month' => 'date',
        'previous_due' => 'decimal:2',
        'current_month_total' => 'decimal:2',
        'total_balance_due' => 'decimal:2',
    ];

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }
}
