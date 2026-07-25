<?php

namespace App\Models;

use App\Enums\Assessment\OccurrenceStatus;
use App\Traits\BelongsToSchool;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use OwenIt\Auditing\Contracts\Auditable;

class AssessmentOccurrence extends Model implements Auditable
{
    use HasFactory, BelongsToSchool, SoftDeletes;
    use \OwenIt\Auditing\Auditable;

    protected $table = 'assessment_occurrences';

    protected $fillable = [
        'school_id',
        'assessment_id',
        'scheduled_date',
        'status',
        'published_at',
        'next_date',
        'meta',
    ];

    protected $casts = [
        'status'         => OccurrenceStatus::class,
        'scheduled_date' => 'date',
        'next_date'      => 'date',
        'published_at'   => 'datetime',
        'meta'           => 'array',
    ];

    // Relationships
    public function assessment() { return $this->belongsTo(Assessment::class); }
    public function results() { return $this->hasMany(AssessmentResult::class); }

    // Convenience pass-throughs to the single source of truth (the status enum)
    public function isPublished(): bool
    {
        return $this->status?->isPublished() ?? false;
    }

    public function isLocked(): bool
    {
        return $this->status?->isLocked() ?? false;
    }
}
