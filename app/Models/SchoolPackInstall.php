<?php

namespace App\Models;

use App\Traits\BelongsToSchool;
use Illuminate\Database\Eloquent\Model;

/**
 * A Compliance Pack installed for a school. Field DEFINITIONS live in code
 * (App\Services\Compliance\Packs\*); this row records that the school has turned
 * that pack on. Do NOT define booted() here — it would shadow BelongsToSchool's
 * booted() and silently kill SchoolScope + auto school_id (cross-tenant leak).
 */
class SchoolPackInstall extends Model
{
    use BelongsToSchool;

    protected $fillable = [
        'school_id',
        'pack_key',
        'is_primary',
        'installed_by',
        'installed_at',
    ];

    protected $casts = [
        'is_primary'   => 'boolean',
        'installed_at' => 'datetime',
    ];

    public function installer()
    {
        return $this->belongsTo(User::class, 'installed_by');
    }
}
