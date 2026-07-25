<?php

namespace App\Models;

use App\Traits\BelongsToSchool;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class FeeDiscount extends Model implements \OwenIt\Auditing\Contracts\Auditable
{
    use HasFactory, BelongsToSchool;
    use \OwenIt\Auditing\Auditable;

    protected $fillable = [
        'name',
        'discount_code',
        'type',
        'amount',
        'description',
    ];

    public function studentFees()
    {
        return $this->belongsToMany(StudentFee::class, 'student_fee_discount');
    }

}