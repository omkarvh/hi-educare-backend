<?php

namespace App\Models;

use App\Traits\BelongsToSchool;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Appraisal extends Model
{
    use HasFactory, BelongsToSchool;

    protected $fillable = [
        'school_id',
        'appraisal_cycle_id',
        'staff_id',
        'reviewer_id',
        'status',
        'overall_score',
        'grade',
        'reviewer_comments',
        'employee_comments',
        'submitted_at',
        'acknowledged_at',
    ];

    protected $casts = [
        'overall_score' => 'decimal:2',
        'submitted_at' => 'datetime',
        'acknowledged_at' => 'datetime',
    ];

    public const STATUSES = [
        'pending'      => 'Pending',
        'self_review'  => 'Self Review',
        'in_review'    => 'In Review',
        'completed'    => 'Completed',
        'acknowledged' => 'Acknowledged',
    ];

    /**
     * Default grade bands, keyed by the minimum percentage that earns the grade.
     * NOTE: kept as a constant for now; the plan calls for moving these into hr_settings.
     */
    public const GRADE_BANDS = [
        90 => 'A+',
        80 => 'A',
        70 => 'B',
        60 => 'C',
        50 => 'D',
        0  => 'E',
    ];

    public function cycle()
    {
        return $this->belongsTo(AppraisalCycle::class, 'appraisal_cycle_id');
    }

    public function staff()
    {
        return $this->belongsTo(Staff::class);
    }

    public function reviewer()
    {
        return $this->belongsTo(User::class, 'reviewer_id');
    }

    public function scores(): HasMany
    {
        return $this->hasMany(AppraisalScore::class);
    }

    /**
     * Map a percentage (0–100) to a grade using the configured bands.
     */
    public static function gradeForPercentage(float $percentage): string
    {
        foreach (self::GRADE_BANDS as $min => $grade) {
            if ($percentage >= $min) {
                return $grade;
            }
        }
        return 'E';
    }

    public function getStatusLabelAttribute(): string
    {
        return self::STATUSES[$this->status] ?? ucfirst(str_replace('_', ' ', $this->status));
    }
}
