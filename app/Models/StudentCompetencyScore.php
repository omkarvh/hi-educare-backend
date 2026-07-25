<?php

namespace App\Models;

use App\Traits\BelongsToSchool;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StudentCompetencyScore extends Model
{
    use BelongsToSchool;

    protected $fillable = [
        'school_id', 'student_id', 'cbc_competency_id',
        'academic_session_id', 'rating', 'remarks',
    ];

    protected $casts = [
        'rating' => 'integer',
    ];

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function competency(): BelongsTo
    {
        return $this->belongsTo(CbcCompetency::class, 'cbc_competency_id');
    }

    public function academicSession(): BelongsTo
    {
        return $this->belongsTo(AcademicSession::class);
    }
}
