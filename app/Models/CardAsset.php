<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

/**
 * A reusable Card Designer upload (logo/signature/image). Phase 4 E6.
 *
 * NOTE: deliberately does NOT use BelongsToSchool — its SchoolScope would hide
 * global (school_id = null) assets from schools. Scoping is done explicitly in
 * the controllers (a school sees its own rows + globals; superadmin sees globals).
 */
class CardAsset extends Model
{
    protected $fillable = ['school_id', 'type', 'name', 'path', 'disk', 'mime', 'size', 'created_by'];

    protected $appends = ['url'];

    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }

    public function getUrlAttribute(): string
    {
        return Storage::disk($this->disk ?: 'public')->url($this->path);
    }

    public function isGlobal(): bool
    {
        return $this->school_id === null;
    }
}
