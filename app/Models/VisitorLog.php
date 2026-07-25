<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Traits\BelongsToSchool;

class VisitorLog extends Model implements \OwenIt\Auditing\Contracts\Auditable
{
    use HasFactory;
    use \OwenIt\Auditing\Auditable;
    use BelongsToSchool;

    protected $fillable = [
        'school_id',
        'student_id',
        'user_id',
        'visitor_name',
        'phone',
        'purpose',
        'person_to_meet',
        'appointment_datetime',
        'status',
        'visit_type',
        'id_card_number',
        'photo',
        'in_time',
        'out_time',
        'notes',
    ];

    protected $casts = [
        'in_time' => 'datetime',
        'out_time' => 'datetime',
        'appointment_datetime' => 'datetime',
    ];

    public function student()
    {
        return $this->belongsTo(Student::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}