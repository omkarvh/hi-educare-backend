<?php

namespace App\Models;

use App\Traits\BelongsToSchool;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use OwenIt\Auditing\Contracts\Auditable;

class LessonPlanTopic extends Model implements Auditable
{
    use HasFactory, BelongsToSchool;
    use \OwenIt\Auditing\Auditable;

    protected $table = 'lesson_plan_topics';

    protected $fillable = [
        'school_id',
        'lesson_plan_id',
        'syllabus_id',
        'topic_text',
        'sort_order',
        'coverage_status',
        'coverage_reason',
        'classwork_id',
        'covered_on',
    ];

    protected $casts = [
        'covered_on' => 'date',
    ];

    // Relationships
    public function lessonPlan() { return $this->belongsTo(LessonPlan::class); }
    public function syllabus() { return $this->belongsTo(Syllabus::class); }
    public function classwork() { return $this->belongsTo(Classwork::class); }
}
