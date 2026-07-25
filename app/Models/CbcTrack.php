<?php

namespace App\Models;

use App\Traits\BelongsToSchool;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CbcTrack extends Model
{
    use BelongsToSchool;

    protected $fillable = ['school_id', 'cbc_pathway_id', 'name'];

    public function pathway(): BelongsTo
    {
        return $this->belongsTo(CbcPathway::class, 'cbc_pathway_id');
    }

    public function subjects(): BelongsToMany
    {
        return $this->belongsToMany(Subject::class, 'cbc_track_subjects')
            ->withPivot('is_compulsory')
            ->withTimestamps();
    }

    public function trackSubjects(): HasMany
    {
        return $this->hasMany(CbcTrackSubject::class);
    }
}
