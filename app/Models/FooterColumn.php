<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * An editable link column in the public site footer.
 * `links` is a JSON array of {label, url, target?} rows.
 */
class FooterColumn extends Model
{
    protected $guarded = [];

    protected $casts = [
        'links' => 'array',
    ];
}
