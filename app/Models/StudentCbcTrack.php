<?php

namespace App\Models;

use App\Traits\BelongsToSchool;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StudentCbcTrack extends Model
{
    use BelongsToSchool;

    protected $fillable = ['school_id', 'student_id', 'cbc_track_id', 'elective_subject_ids'];

    protected $casts = [
        'elective_subject_ids' => 'array',
    ];

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function track(): BelongsTo
    {
        return $this->belongsTo(CbcTrack::class, 'cbc_track_id');
    }
}
