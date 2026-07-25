<?php

namespace App\Models;

use App\Traits\BelongsToSchool;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use OwenIt\Auditing\Contracts\Auditable;

class PtmFollowup extends Model implements Auditable
{
    use HasFactory, BelongsToSchool;
    use \OwenIt\Auditing\Auditable;

    protected $table = 'ptm_followups';

    protected $fillable = [
        'school_id',
        'ptm_meeting_id',
        'student_id',
        'assigned_to',
        'action_plan',
        'due_date',
        'status',
        'completed_at',
        'created_by',
    ];

    protected $casts = [
        'due_date'     => 'date',
        'completed_at' => 'datetime',
    ];

    // Relationships
    public function meeting() { return $this->belongsTo(PtmMeeting::class, 'ptm_meeting_id'); }
    public function student() { return $this->belongsTo(Student::class); }
    public function assignee() { return $this->belongsTo(Staff::class, 'assigned_to'); }
    public function creator() { return $this->belongsTo(Staff::class, 'created_by'); }
}
