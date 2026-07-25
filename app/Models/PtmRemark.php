<?php

namespace App\Models;

use App\Traits\BelongsToSchool;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use OwenIt\Auditing\Contracts\Auditable;

class PtmRemark extends Model implements Auditable
{
    use HasFactory, BelongsToSchool;
    use \OwenIt\Auditing\Auditable;

    protected $table = 'ptm_remarks';

    protected $fillable = [
        'school_id',
        'ptm_meeting_id',
        'ptm_invitation_id',
        'student_id',
        'staff_id',
        'academic_session_id',
        'performance_remark',
        'attendance_remark',
        'behaviour_remark',
        'overall_rating',
        'visible_to_parent',
    ];

    protected $casts = [
        'visible_to_parent' => 'boolean',
        'overall_rating'    => 'integer',
    ];

    // Relationships
    public function meeting() { return $this->belongsTo(PtmMeeting::class, 'ptm_meeting_id'); }
    public function invitation() { return $this->belongsTo(PtmInvitation::class, 'ptm_invitation_id'); }
    public function student() { return $this->belongsTo(Student::class); }
    public function staff() { return $this->belongsTo(Staff::class); }
    public function academicSession() { return $this->belongsTo(AcademicSession::class); }
}
