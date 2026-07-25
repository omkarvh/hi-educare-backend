<?php

namespace App\Models;

use App\Traits\BelongsToSchool;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * Append-only approval audit trail (not Auditable — it IS the audit record).
 */
class LessonPlanReview extends Model
{
    use HasFactory, BelongsToSchool;

    protected $table = 'lesson_plan_reviews';

    protected $fillable = [
        'school_id',
        'lesson_plan_id',
        'actor_staff_id',
        'actor_role',
        'action',
        'from_status',
        'to_status',
        'revision_number',
        'comment',
    ];

    // Relationships
    public function lessonPlan() { return $this->belongsTo(LessonPlan::class); }
    public function actor() { return $this->belongsTo(Staff::class, 'actor_staff_id'); }
}
