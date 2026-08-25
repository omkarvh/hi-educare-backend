<?php

declare(strict_types=1);

namespace App\Models;

use App\Traits\BelongsToSchool;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Per-school Engagement auto-send config — one row per school.
 *
 * Must NOT declare booted() — BelongsToSchool owns it (defining booted() would
 * silently drop the SchoolScope + auto school_id).
 */
class EngagementSetting extends Model
{
    use HasFactory, BelongsToSchool;

    protected $fillable = [
        'school_id',
        'birthday_students_enabled',
        'birthday_staff_enabled',
        'birthday_student_certificate_id',
        'birthday_staff_certificate_id',
        'festivals_enabled',
        'festival_certificate_id',
        'send_time',
    ];

    protected $casts = [
        'birthday_students_enabled' => 'boolean',
        'birthday_staff_enabled'    => 'boolean',
        'festivals_enabled'         => 'boolean',
    ];

    public function birthdayStudentDesign(): BelongsTo
    {
        return $this->belongsTo(Certificate::class, 'birthday_student_certificate_id');
    }

    public function birthdayStaffDesign(): BelongsTo
    {
        return $this->belongsTo(Certificate::class, 'birthday_staff_certificate_id');
    }

    public function festivalDesign(): BelongsTo
    {
        return $this->belongsTo(Certificate::class, 'festival_certificate_id');
    }
}
