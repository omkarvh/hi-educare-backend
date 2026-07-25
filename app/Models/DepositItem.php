<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DepositItem extends Model
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'fee_deposit_id',
        'student_fee_item_id',
        'amount',
        'fine_amount',
        'discount_amount',
    ];

    /**
     * Get the student fee ledger item that this deposit was applied to.
     *
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo
     */
    public function studentFeeItem() // <-- ADD THIS METHOD
    {
        return $this->belongsTo(StudentFeeItem::class);
    }

    /**
     * Get the parent fee deposit record for this item.
     *
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo
     */
    public function feeDeposit() // <-- Also good to have this one
    {
        return $this->belongsTo(FeeDeposit::class)->withTrashed();
    }
}