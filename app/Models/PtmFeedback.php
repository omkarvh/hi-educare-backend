<?php

namespace App\Models;

use App\Traits\BelongsToSchool;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PtmFeedback extends Model
{
    use HasFactory, BelongsToSchool;

    protected $table = 'ptm_feedback';

    protected $fillable = [
        'school_id',
        'ptm_meeting_id',
        'student_id',
        'submitted_by_user_id',
        'rating',
        'comments',
    ];

    protected $casts = [
        'rating' => 'integer',
    ];

    // Relationships
    public function meeting() { return $this->belongsTo(PtmMeeting::class, 'ptm_meeting_id'); }
    public function student() { return $this->belongsTo(Student::class); }
    public function submittedBy() { return $this->belongsTo(User::class, 'submitted_by_user_id'); }
}
