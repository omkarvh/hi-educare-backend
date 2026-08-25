<?php

namespace App\Models;

use App\Traits\BelongsToSchool;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class FeeGroup extends Model
{
    use HasFactory, BelongsToSchool;

    // school_id is assignable so callers outside a web request (queued imports,
    // console commands) can set it explicitly — BelongsToSchool's fallback reads
    // the authenticated user, which does not exist there. Every controller writes
    // through an explicit $request->only() whitelist, so this adds no
    // mass-assignment surface.
    protected $fillable = ['school_id', 'name', 'description'];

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