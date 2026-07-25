<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class WalletTransaction extends Model
{
    protected $fillable = [
        'school_id',
        'student_id',
        'type', // credit, debit
        'amount',
        'description',
        'fee_deposit_id',
    ];

    public function student()
    {
        return $this->belongsTo(Student::class);
    }

    public function deposit()
    {
        return $this->belongsTo(FeeDeposit::class, 'fee_deposit_id');
    }
}
