<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Gateway extends Model
{
    use HasFactory;
    protected $guarded = [];
    protected $casts = ['credentials' => 'encrypted:array', 'is_active' => 'boolean'];

    /**
     * Schools that have configured this gateway (inverse of School::gateways()).
     * Used by the superadmin console to show and gate usage (withCount('schools')).
     */
    public function schools()
    {
        return $this->belongsToMany(School::class, 'school_gateway')
            ->using(SchoolGateway::class);
    }
}
