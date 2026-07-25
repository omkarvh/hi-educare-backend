<?php

declare(strict_types=1);

namespace App\Models;

use App\Traits\BelongsToSchool;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LiveClassAttendance extends Model implements \OwenIt\Auditing\Contracts\Auditable
{
    use HasFactory, BelongsToSchool;
    use \OwenIt\Auditing\Auditable;

    protected $table = 'live_class_attendances';

    protected $fillable = [
        'live_class_id',
        'user_id',
        'user_type',
        'student_id',
        'staff_id',
        'joined_at',
        'left_at',
        'duration_minutes',
        'ip_address',
        'device_info',
        'school_id',
    ];

    protected $casts = [
        'joined_at' => 'datetime',
        'left_at' => 'datetime',
        'duration_minutes' => 'integer',
    ];

    public function liveClass(): BelongsTo
    {
        return $this->belongsTo(LiveClass::class, 'live_class_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class, 'student_id');
    }

    public function staff(): BelongsTo
    {
        return $this->belongsTo(Staff::class, 'staff_id');
    }

    /**
     * Get the computed status of the attendance.
     */
    public function getStatusAttribute(): string
    {
        if (!$this->joined_at) {
            return 'absent';
        }

        $classStart = $this->liveClass->actual_start_time ?? $this->liveClass->start_time;
        $classEnd = $this->liveClass->actual_end_time ?? ($classStart->copy()->addMinutes((int)$this->liveClass->duration_minutes));

        $totalDuration = max(1, $classStart->diffInMinutes($classEnd));

        // Late = joined more than 5 minutes after class started
        $isLate = $this->joined_at->diffInMinutes($classStart) > 5 && $this->joined_at->gt($classStart);

        // Left early = left before class ended (with 2 min grace)
        $leftEarly = $this->left_at && $this->left_at->lt($classEnd->subMinutes(2));

        // Minimum attendance threshold = 75% of class duration
        $attended = $this->duration_minutes >= ($totalDuration * 0.75);

        if (!$attended) {
            return 'insufficient';
        }
        if ($isLate && $leftEarly) {
            return 'partial';
        }
        if ($isLate) {
            return 'late';
        }
        if ($leftEarly) {
            return 'left_early';
        }
        return 'present';
    }
}
