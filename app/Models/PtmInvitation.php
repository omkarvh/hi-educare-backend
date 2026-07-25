<?php

namespace App\Models;

use App\Traits\BelongsToSchool;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PtmInvitation extends Model
{
    use HasFactory, BelongsToSchool;

    protected $table = 'ptm_invitations';

    protected $fillable = [
        'school_id',
        'ptm_meeting_id',
        'student_id',
        'guardian_phone',
        'slot_time',
        'notified_at',
        'notification_status',
        'attendance_status',
        'checked_in_at',
        'recorded_by',
    ];

    protected $casts = [
        'notified_at'   => 'datetime',
        'checked_in_at' => 'datetime',
    ];

    // Relationships
    public function meeting() { return $this->belongsTo(PtmMeeting::class, 'ptm_meeting_id'); }
    public function student() { return $this->belongsTo(Student::class); }
    public function recorder() { return $this->belongsTo(Staff::class, 'recorded_by'); }
    public function remark() { return $this->hasOne(PtmRemark::class, 'ptm_invitation_id'); }
}
