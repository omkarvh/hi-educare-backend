<?php

namespace App\Models;

use App\Traits\BelongsToSchool;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class StudentFee extends Model implements \OwenIt\Auditing\Contracts\Auditable
{
    use HasFactory, BelongsToSchool;
    use \OwenIt\Auditing\Auditable;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'student_id',
        'fee_group_id',
        'total_amount',
        'paid_amount',
        'discount_amount',
        'due_amount',
        'status',
    ];

    /**
     * Get the fee group associated with this fee record.
     */
    public function feeGroup()
    {
        return $this->belongsTo(FeeGroup::class);
    }

    /**
     * Get the student associated with this fee record.
     */
    public function student()
    {
        return $this->belongsTo(Student::class);
    }

    /**
     * Get all the individual deposits (payments) for this fee record.
     */
    public function deposits()
    {
        return $this->hasMany(FeeDeposit::class);
    }
    public function appliedDiscounts()
    {
        return $this->belongsToMany(FeeDiscount::class, 'student_fee_discount')
                    ->withPivot('amount')
                    ->withTimestamps();
    }

    public function items()
    {
        return $this->hasMany(StudentFeeItem::class);
    }
    

    /**
     * Recalculate summary totals from child items.
     * Optimized: uses a single aggregation query instead of 4 separate SUM queries.
     */
    public function recalculate()
    {
        // 1. Single query to get all sums at once
        $totals = $this->items()
            ->selectRaw('SUM(amount) as total_amount, SUM(paid_amount) as paid_amount, SUM(discount_amount) as discount_amount')
            ->first();

        $this->total_amount = $totals->total_amount ?? 0;
        $this->paid_amount = $totals->paid_amount ?? 0;
        $this->discount_amount = $totals->discount_amount ?? 0;

        // 2. Calculate the final due amount (fine is dynamic, not stored)
        $this->due_amount = $this->total_amount - $this->paid_amount - $this->discount_amount;

        // 3. Update the overall status
        if ($this->due_amount <= 0) {
            $this->status = 'paid';
        } elseif ($this->paid_amount > 0) {
            $this->status = 'partial';
        } else {
            $this->status = 'unpaid';
        }

        // 4. Save the updated summary record.
        $this->save();
    }
 

}