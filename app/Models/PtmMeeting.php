<?php

namespace App\Models;

use App\Traits\BelongsToSchool;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use OwenIt\Auditing\Contracts\Auditable;

class PtmMeeting extends Model implements Auditable
{
    use HasFactory, BelongsToSchool;
    use \OwenIt\Auditing\Auditable;

    protected $table = 'ptm_meetings';

    protected $fillable = [
        'school_id',
        'academic_session_id',
        'title',
        'description',
        'scope',
        'school_class_id',
        'section_id',
        'meeting_date',
        'start_time',
        'end_time',
        'mode',
        'venue',
        'online_link',
        'status',
        'created_by',
    ];

    protected $casts = [
        'meeting_date' => 'date',
    ];

    // Relationships
    public function academicSession() { return $this->belongsTo(AcademicSession::class); }
    public function schoolClass() { return $this->belongsTo(SchoolClass::class); }
    public function section() { return $this->belongsTo(Section::class); }
    public function creator() { return $this->belongsTo(Staff::class, 'created_by'); }

    public function invitations() { return $this->hasMany(PtmInvitation::class); }
    public function remarks() { return $this->hasMany(PtmRemark::class); }
    public function feedback() { return $this->hasMany(PtmFeedback::class); }
    public function followups() { return $this->hasMany(PtmFollowup::class); }
}
