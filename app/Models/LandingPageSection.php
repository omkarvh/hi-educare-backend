<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory; // <-- THIS IS THE FIX
use Illuminate\Database\Eloquent\Model;

class LandingPageSection extends Model
{
    use HasFactory;
    
    protected $guarded = [];

    /**
     * The attributes that should be cast.
     *
     * @var array
     */
    protected $casts = [
        'content' => 'array',
        'is_visible' => 'boolean',
    ];
}