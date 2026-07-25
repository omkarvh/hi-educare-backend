<?php

namespace App\Models;

use App\Traits\BelongsToSchool;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use OwenIt\Auditing\Contracts\Auditable;

class Notice extends Model implements Auditable
{
    use HasFactory, BelongsToSchool;
    use \OwenIt\Auditing\Auditable;

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'title',
        'content',
        'published_at',
        'priority',
        'is_popup',
        'popup_expires_at',
        'recipient_type',
        'noticable_id',
        'noticable_type',
        'social_posted_to',
    ];

    /**
     * THIS IS THE CRITICAL FIX.
     * The attributes that should be cast to native types.
     * This tells Laravel to treat these columns as date objects.
     *
     * @var array
     */
    protected $casts = [
        'published_at' => 'datetime',
        'popup_expires_at' => 'datetime',
        'is_popup' => 'boolean',
        'social_posted_to' => 'array',
    ];

    /**
     * Get the parent noticable model (SchoolClass or Section).
     */
    public function noticable()
    {
        return $this->morphTo();
    }
}