<?php

namespace App\Models;

use App\Traits\BelongsToSchool;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use OwenIt\Auditing\Contracts\Auditable;

class OsmAnswerSheet extends Model implements Auditable
{
    use HasFactory, BelongsToSchool;
    use \OwenIt\Auditing\Auditable;

    protected $table = 'osm_answer_sheets';

    protected $fillable = [
        'school_id',
        'osm_session_id',
        'academic_session_id',
        'student_id',
        'code',
        'page_count',
        'file_path',
        'file_mime',
        'status',
        'assigned_evaluator_id',
        'assigned_at',
        'evaluated_at',
        'total_score',
        'evaluation_time_seconds',
        'reject_reason',
    ];

    protected $casts = [
        'assigned_at'  => 'datetime',
        'evaluated_at' => 'datetime',
        'total_score'  => 'float',
        'page_count'   => 'integer',
    ];

    public function session() { return $this->belongsTo(OsmSession::class, 'osm_session_id'); }
    public function student() { return $this->belongsTo(Student::class); }
    public function pages() { return $this->hasMany(OsmAnswerSheetPage::class)->orderBy('page_number'); }
    public function marks() { return $this->hasMany(OsmMark::class); }
    public function assignedEvaluator() { return $this->belongsTo(Staff::class, 'assigned_evaluator_id'); }
    public function moderationLogs() { return $this->hasMany(OsmModerationLog::class); }

    public function getIsPdfAttribute(): bool
    {
        return $this->file_mime === 'application/pdf';
    }
}
