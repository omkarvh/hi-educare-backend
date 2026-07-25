<?php

namespace App\Models;

use App\Traits\BelongsToSchool;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class StaffAttendance extends Model
{
    use HasFactory, BelongsToSchool;

    protected $fillable = [
        'school_id',
        'staff_id',
        'attendance_date',
        'status',
        'method',
        'remarks',
        'punch_in_time',
        'punch_in_lat',
        'punch_in_lng',
        'punch_in_ip',
        'punch_in_device_uuid',
        'punch_in_is_mocked',
        'punch_in_accuracy',
        'punch_out_time',
        'punch_out_lat',
        'punch_out_lng',
        'punch_out_ip',
        'punch_out_device_uuid',
        'punch_out_is_mocked',
        'punch_out_accuracy',
        'location_status',
        'is_overridden'
    ];

    protected $casts = [
        'attendance_date' => 'date',
        // Cast punch timestamps so they are real Carbon instants (stored in the
        // app timezone). The self-attendance API converts them to UTC ISO-8601
        // explicitly so the app can render them in the school timezone.
        'punch_in_time' => 'datetime',
        'punch_out_time' => 'datetime',
        'punch_in_is_mocked' => 'boolean',
        'punch_out_is_mocked' => 'boolean',
    ];

    public function staff()
    {
        return $this->belongsTo(Staff::class);
    }
}