<?php

namespace App\Models;

use App\Traits\BelongsToSchool; // <-- ADD: Import the trait
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Department extends Model
{
    use HasFactory, BelongsToSchool; // <-- ADD: Use the trait for automatic school filtering

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'school_id',
        'name',
    ];
}