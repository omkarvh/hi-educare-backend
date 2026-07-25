<?php

namespace App\Models;

use App\Traits\BelongsToSchool;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CbcAssessment extends Model
{
    use BelongsToSchool;

    protected $fillable = [
        'school_id', 'school_class_id', 'section_id', 'subject_id',
        'staff_id', 'assessment_name', 'assessment_date', 'task_type', 'max_rating',
    ];

    protected $casts = [
        'assessment_date' => 'date',
        'max_rating' => 'integer',
    ];

    public function schoolClass(): BelongsTo
    {
        return $this->belongsTo(SchoolClass::class);
    }

    public function section(): BelongsTo
    {
        return $this->belongsTo(Section::class);
    }

    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class);
    }

    public function records(): HasMany
    {
        return $this->hasMany(CbcAssessmentRecord::class);
    }

    public function portfolios(): HasMany
    {
        return $this->hasMany(CbcPortfolio::class);
    }
}
