<?php

namespace App\Models;

use App\Traits\BelongsToSchool;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use OwenIt\Auditing\Contracts\Auditable;

class LessonPlanComment extends Model implements Auditable
{
    use HasFactory, BelongsToSchool;
    use \OwenIt\Auditing\Auditable;

    protected $table = 'lesson_plan_comments';

    protected $fillable = [
        'school_id',
        'lesson_plan_id',
        'lesson_plan_topic_id',
        'section',
        'reviewer_staff_id',
        'comment',
        'is_resolved',
    ];

    protected $casts = [
        'is_resolved' => 'boolean',
    ];

    // Relationships
    public function lessonPlan() { return $this->belongsTo(LessonPlan::class); }
    public function topic() { return $this->belongsTo(LessonPlanTopic::class, 'lesson_plan_topic_id'); }
    public function reviewer() { return $this->belongsTo(Staff::class, 'reviewer_staff_id'); }
}
