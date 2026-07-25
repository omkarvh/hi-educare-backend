<?php

namespace App\Traits;

use App\Models\School;
use App\Scopes\SchoolScope;
use Illuminate\Support\Facades\Auth;

trait BelongsToSchool
{
    /**
     * The "booted" method of the model.
     */
    protected static function booted(): void
    {
        // Apply our SchoolScope to the model.
        static::addGlobalScope(new SchoolScope);

        // Set the school_id automatically when creating a new record.
        static::creating(function ($model) {
            if (Auth::check() && Auth::user()->school_id) {
                $model->school_id = Auth::user()->school_id;
            }
        });
    }

    /**
     * Define the relationship to the School model.
     */
    public function school()
    {
        return $this->belongsTo(School::class);
    }
}