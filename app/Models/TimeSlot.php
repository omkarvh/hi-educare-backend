<?php
namespace App\Models;
use App\Traits\BelongsToSchool;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
class TimeSlot extends Model
{
    use HasFactory, BelongsToSchool;
    protected $fillable = ['name', 'academic_session_id', 'period_set_id', 'type', 'start_time', 'end_time', 'sort_order'];

    /** Periods that hold lessons (excludes recess/lunch breaks). */
    public function scopeTeaching($query)
    {
        return $query->where('type', 'teaching');
    }

    /** Whether this slot is a non-teaching break (recess/lunch). */
    public function isBreak(): bool
    {
        return $this->type === 'break';
    }

    public function academicSession()
    {
        return $this->belongsTo(AcademicSession::class);
    }

    /** The period set (shift) this slot belongs to. */
    public function periodSet()
    {
        return $this->belongsTo(PeriodSet::class);
    }
}