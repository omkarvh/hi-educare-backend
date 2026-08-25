<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Per-school Firebase config (white-label / Tier B).
 *
 * @see database/migrations/2026_07_30_000001_create_school_fcm_configs_table.php
 */
class SchoolFcmConfig extends Model
{
    protected $guarded = [];

    protected $casts = [
        'is_active'     => 'boolean',
        'app_config'    => 'array',
        // server_config holds a private key when Tier C lands — never store it
        // in plaintext. `encrypted` is a no-op for the currently-null column.
        'server_config' => 'encrypted',
    ];

    /** Keep the service-account JSON out of array/JSON serialisation. */
    protected $hidden = ['server_config'];

    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }
}
