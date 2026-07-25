<?php

namespace App\Models;

use App\Traits\BelongsToSchool;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CbcPortfolio extends Model
{
    use BelongsToSchool;

    protected $fillable = [
        'school_id', 'student_id', 'cbc_assessment_id',
        'cbc_sub_strand_id', 'file_path', 'file_type', 'caption',
    ];

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function assessment(): BelongsTo
    {
        return $this->belongsTo(CbcAssessment::class, 'cbc_assessment_id');
    }

    public function subStrand(): BelongsTo
    {
        return $this->belongsTo(CbcSubStrand::class, 'cbc_sub_strand_id');
    }
}
