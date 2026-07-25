<?php

namespace App\Models;

use App\Traits\BelongsToSchool; 
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class OnlinePaymentRecord extends Model
{
    use HasFactory, BelongsToSchool;

    protected $fillable = [
        'school_id',
        'student_fee_id',
        'order_id',
        'transaction_id',
        'amount',
        'gateway_charge',
        'total_amount',
        'currency',
        'status',
        // ✅ ADDED THESE TO ALLOW SAVING
        'proof_file',
        'admin_note',
        // In-app checkout bridge target (redirect / form-POST gateways).
        'checkout_url',
        'checkout_params',
    ];

    protected $casts = [
        'checkout_params' => 'array',
    ];

    public function studentFee()
    {
        return $this->belongsTo(StudentFee::class);
    }
}