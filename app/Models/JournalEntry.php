<?php

namespace App\Models;

use App\Traits\BelongsToSchool;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class JournalEntry extends Model
{
    use HasFactory, BelongsToSchool;

    protected $fillable = [
        'school_id',
        'financial_year_id',
        'voucher_type',
        'voucher_number',
        'voucher_date',
        'narration',
        'source_type',
        'source_id',
        'total_amount',
        'is_posted',
        'is_reversed',
        'reversed_by',
        'created_by',
    ];

    protected $casts = [
        'voucher_date' => 'date',
        'total_amount' => 'decimal:2',
        'is_posted'    => 'boolean',
        'is_reversed'  => 'boolean',
    ];

    public function lines()
    {
        return $this->hasMany(JournalEntryLine::class);
    }

    public function financialYear()
    {
        return $this->belongsTo(FinancialYear::class);
    }

    public function createdBy()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /** The reversal entry that cancelled this one (if any). */
    public function reversal()
    {
        return $this->belongsTo(JournalEntry::class, 'reversed_by');
    }

    /** The originating record (FeeDeposit, Income, Expense, ...). */
    public function source()
    {
        return $this->morphTo();
    }
}
