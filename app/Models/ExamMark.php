<?php

namespace App\Models;

use App\Traits\BelongsToSchool;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ExamMark extends Model implements \OwenIt\Auditing\Contracts\Auditable
{
    use HasFactory, BelongsToSchool;
    use \OwenIt\Auditing\Auditable;

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'exam_marks';

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'school_id',
        'exam_mark_distribution_id',
        'student_id',
        'marks_obtained',
        'attendance_status',
        'notes',
    ];

    protected $casts = [
        'marks_obtained' => 'float',
    ];


    /**
     * Get the exam mark distribution associated with the mark.
     */
    public function examMarkDistribution()
    {
        return $this->belongsTo(ExamMarkDistribution::class);
    }

    /**
     * Alias for examMarkDistribution to support reporting.
     */
    public function distribution()
    {
        return $this->belongsTo(ExamMarkDistribution::class, 'exam_mark_distribution_id');
    }

    /**
     * Get the student that this mark belongs to.
     */
    public function student()
    {
        return $this->belongsTo(Student::class);
    }
}
