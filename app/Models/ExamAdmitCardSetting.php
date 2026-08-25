<?php

namespace App\Models;

use App\Traits\BelongsToSchool;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ExamAdmitCardSetting extends Model
{
    use HasFactory, BelongsToSchool;

    protected $fillable = [
        'school_id',
        'exam_id',
        'template_id',
        'is_released',
        'release_from',
        'available_until',
        'fee_lock_mode',
        'max_allowed_due',
        'instructions',
        'reporting_time',
        'exam_centre',
        'show_photo',
        'show_signature',
        'principal_name',
        'controller_name',
        'hall_ticket_prefix',
    ];

    protected $casts = [
        'is_released'     => 'boolean',
        'release_from'    => 'datetime',
        'available_until' => 'datetime',
        'max_allowed_due' => 'decimal:2',
        'show_photo'      => 'boolean',
        'show_signature'  => 'boolean',
    ];

    public function exam()
    {
        return $this->belongsTo(Exam::class);
    }

    /**
     * The admit card design this exam prints with. Null = fall back to the
     * school default, then to the auto-provisioned classic design.
     *
     * NOTE: no booted() hook on this model, ever — defining one on a
     * BelongsToSchool model silently drops SchoolScope and the auto school_id.
     */
    public function template()
    {
        return $this->belongsTo(Certificate::class, 'template_id');
    }
}
