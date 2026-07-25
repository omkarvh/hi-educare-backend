<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\Pivot;

/**
 * =========================================================================
 * NEW: Custom Pivot Model
 * =========================================================================
 * This model represents the intermediate table between schools and gateways.
 * Its primary purpose here is to cast the 'credentials' JSON column
 * to and from a PHP array automatically.
 */
class SchoolGateway extends Pivot
{
    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'school_gateway';

    /**
     * The attributes that should be cast.
     *
     * @var array
     */
    protected $casts = [
        'credentials' => 'array', // This is the magic line!
    ];
}