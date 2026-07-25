<?php

namespace App\Models;

use App\Traits\BelongsToSchool;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class LessonPlanSetting extends Model
{
    use HasFactory, BelongsToSchool;

    protected $table = 'lesson_plan_settings';

    protected $fillable = [
        'school_id',
        'hod_step_enabled',
        'reminder_enabled',
        'reminder_day',
        'reminder_time',
        'submission_deadline_day',
        'submission_deadline_time',
        'allow_edit_after_submit',
    ];

    protected $casts = [
        'hod_step_enabled'        => 'boolean',
        'reminder_enabled'        => 'boolean',
        'allow_edit_after_submit' => 'boolean',
    ];
}
