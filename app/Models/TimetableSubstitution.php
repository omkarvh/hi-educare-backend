<?php

namespace App\Models;

use App\Traits\BelongsToSchool;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TimetableSubstitution extends Model
{
    use HasFactory, BelongsToSchool;

    protected $fillable = [
        'school_id',
        'academic_session_id',
        'timetable_id',
        'date',
        'original_staff_id',
        'substitute_staff_id',
        'reason',
        'created_by',
    ];

    protected $casts = [
        'date' => 'date',
    ];

    public function timetable(): BelongsTo
    {
        return $this->belongsTo(Timetable::class);
    }

    public function originalStaff(): BelongsTo
    {
        return $this->belongsTo(Staff::class, 'original_staff_id');
    }

    public function substituteStaff(): BelongsTo
    {
        return $this->belongsTo(Staff::class, 'substitute_staff_id');
    }
}
