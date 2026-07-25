<?php

namespace App\Models;

use App\Traits\BelongsToSchool;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class FeeGroup extends Model
{
    use HasFactory, BelongsToSchool;

    protected $fillable = ['name', 'description'];

    public function feeTypes()
    {
        return $this->belongsToMany(FeeType::class, 'fee_group_fee_type')
                    ->withPivot('amount', 'due_date', 'demand_date', 'fine_type', 'fine_amount') // Add new fields
                    ->withTimestamps();
    }



    public function fineRules()
    {
        return $this->hasMany(FeeFineRule::class);
    }
}