<?php

namespace App\Models;

use App\Traits\BelongsToSchool;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CbcSubStrand extends Model
{
    use BelongsToSchool;

    protected $fillable = [
        'school_id', 'cbc_strand_id', 'name', 'learning_outcome',
        'rubric_1', 'rubric_2', 'rubric_3', 'rubric_4',
    ];

    public function strand(): BelongsTo
    {
        return $this->belongsTo(CbcStrand::class, 'cbc_strand_id');
    }

    public function assessmentRecords(): HasMany
    {
        return $this->hasMany(CbcAssessmentRecord::class);
    }
}
