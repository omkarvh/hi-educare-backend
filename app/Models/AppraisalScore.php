<?php

namespace App\Models;

use App\Traits\BelongsToSchool;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AppraisalScore extends Model
{
    use HasFactory, BelongsToSchool;

    protected $fillable = [
        'school_id',
        'appraisal_id',
        'appraisal_criteria_id',
        'criterion_name',
        'weight',
        'max_score',
        'score',
        'comment',
    ];

    protected $casts = [
        'weight' => 'decimal:2',
        'max_score' => 'integer',
        'score' => 'decimal:2',
    ];

    public function appraisal()
    {
        return $this->belongsTo(Appraisal::class);
    }

    public function criteria()
    {
        return $this->belongsTo(AppraisalCriteria::class, 'appraisal_criteria_id');
    }
}
