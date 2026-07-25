<?php

namespace App\Models;

use App\Traits\BelongsToSchool;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ExamResultPublication extends Model
{
    use HasFactory, BelongsToSchool;

    protected $fillable = [
        'school_id',
        'exam_id',
        'school_class_id',
        'section_id',
        'is_published',
        'published_at',
        'scheduled_release_at',
        'fee_lock_mode',
        'max_allowed_due',
        'is_public',
        'show_public_toppers',
        'display_rank',
        'notified_at',
    ];

    protected $casts = [
        'is_published'         => 'boolean',
        'published_at'         => 'datetime',
        'scheduled_release_at' => 'datetime',
        'max_allowed_due'      => 'decimal:2',
        'is_public'            => 'boolean',
        'show_public_toppers'  => 'boolean',
        'notified_at'          => 'datetime',
    ];

    public function exam()
    {
        return $this->belongsTo(Exam::class);
    }

    public function schoolClass()
    {
        return $this->belongsTo(SchoolClass::class);
    }

    public function section()
    {
        return $this->belongsTo(Section::class);
    }
}
