<?php

namespace App\Models;

use App\Traits\BelongsToSchool;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Carbon\Carbon;

class StudentFeeItem extends Model
{
    use HasFactory, BelongsToSchool;

    protected $fillable = [
        // Was missing, so every create(['school_id' => …]) here was silently
        // dropped by mass-assignment protection and the value only ever arrived
        // via BelongsToSchool's auth-based fallback — which is absent in a queued
        // job, leaving a NOT NULL column empty.
        'school_id',
        'student_fee_id',
        'fee_type_id',
        'transport_route_id',
        'route_stop_id',
        'demand_date',
        'due_date',
        'amount',
        'paid_amount',
        'discount_amount',
        'fine_amount',
        'due_amount',
        'status'
    ];

    protected $casts = [
        'due_date' => 'date',
    ];

    /**
     * Tenancy backstop — see the same note on StudentFee. The parent fee record
     * owns the answer when no authenticated user exists to supply it.
     *
     * NOTE: boot(), not booted(); booted() belongs to BelongsToSchool and holds
     * the SchoolScope registration.
     */
    protected static function boot()
    {
        parent::boot();

        static::creating(function (StudentFeeItem $item) {
            if (empty($item->school_id) && $item->student_fee_id) {
                $item->school_id = StudentFee::withoutGlobalScopes()
                    ->whereKey($item->student_fee_id)
                    ->value('school_id');
            }
        });
    }

    public function feeType()
    {
        return $this->belongsTo(FeeType::class);
    }

    public function transportRoute()
    {
        return $this->belongsTo(TransportRoute::class);
    }

    public function routeStop()
    {
        return $this->belongsTo(RouteStop::class);
    }

    public function studentFee()
    {
        return $this->belongsTo(StudentFee::class);
    }

    public function depositItems()
    {
        return $this->hasMany(DepositItem::class);
    }

    public function calculateFine()
    {
        // 1. No fine if already paid
        if ($this->status === 'paid') {
            return 0;
        }

        // 2. No fine if the due date has not passed
        // We use Carbon to ensure date comparison works correctly
        $dueDate = \Carbon\Carbon::parse($this->due_date);
        $today = \Carbon\Carbon::now()->startOfDay(); // Compare start of day to avoid time issues

        if ($today->lessThanOrEqualTo($dueDate)) {
            return 0;
        }

        // 3. Ensure Relationships exist
        // Check if feeGroup exists to prevent "property of non-object" errors
        if (!$this->studentFee || !$this->studentFee->feeGroup) {
            return 0;
        }

        $feeGroup = $this->studentFee->feeGroup;

        // 4. THE FIX: Find the FeeType from the collection using 'id'
        // We access ->feeTypes (property) instead of ->feeTypes() (method) 
        // to utilize eager loading and avoid SQL column errors.
        $feeType = $feeGroup->feeTypes->where('id', $this->fee_type_id)->first();

        // Safety Check: If fee type or pivot data is missing, return 0
        if (!$feeType || !$feeType->pivot) {
            return 0;
        }

        $feeTypePivot = $feeType->pivot;

        // 5. Calculate Fine based on Pivot Data
        if ($feeTypePivot->fine_type === 'none') {
            return 0;
        }

        if ($feeTypePivot->fine_type === 'fixed') {
            return (float) $feeTypePivot->fine_amount;
        }

        if ($feeTypePivot->fine_type === 'percentage') {
            return ($this->amount * $feeTypePivot->fine_amount) / 100;
        }

        return 0;
    }
}
