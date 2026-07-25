<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Superadmin-set per-(channel, category, destination country) pricing for the
 * platform comms path. `category = null` = any category; `country = null` =
 * any destination. Most-specific active row wins.
 *
 * @see \App\Services\Comms\CommsWalletService::rateFor()
 */
class CommsRateCard extends Model
{
    protected $fillable = [
        'channel',
        'category',
        'country',
        'rate',
        'cost',
        'is_active',
        'effective_from',
    ];

    protected $casts = [
        'rate'           => 'decimal:4',
        'cost'           => 'decimal:4',
        'is_active'      => 'boolean',
        'effective_from' => 'date',
    ];
}
