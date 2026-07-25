<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Plan extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'is_trial',
        'trial_days',
        'max_students',
        'price_monthly',
        'price_yearly',
        'storage_limit_mb',
        'description',
        'features',
        'is_popular',
    ];

    protected $casts = [
        'is_trial'         => 'boolean',
        'is_popular'       => 'boolean',
        'features'         => 'json',
        'trial_days'       => 'integer',
        'max_students'     => 'integer',
        'storage_limit_mb' => 'integer',
    ];

    /**
     * Get the schools associated with the plan.
     */
    public function schools()
    {
        return $this->hasMany(School::class);
    }
}
