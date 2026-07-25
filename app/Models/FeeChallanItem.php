<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FeeChallanItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'fee_challan_id',
        'student_fee_item_id',
        'description',
        'amount',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
    ];

    public function challan(): BelongsTo
    {
        return $this->belongsTo(FeeChallan::class, 'fee_challan_id');
    }

    public function studentFeeItem(): BelongsTo
    {
        return $this->belongsTo(StudentFeeItem::class);
    }
}
