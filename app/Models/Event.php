<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Traits\BelongsToSchool;
use OwenIt\Auditing\Contracts\Auditable;

class Event extends Model implements Auditable
{
    use HasFactory, BelongsToSchool;
    use \OwenIt\Auditing\Auditable;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'school_id',
        'title',
        'description',
        'start_date',
        'end_date',
        'type',
        'applies_to',
        'eventable_id',
        'eventable_type',
        'social_posted_to',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'start_date' => 'date',
        'end_date' => 'date',
        'social_posted_to' => 'array',
    ];

    /**
     * Get the parent eventable model (like a SchoolClass or null for all).
     */
    public function eventable()
    {
        return $this->morphTo();
    }
}