<?php

namespace App\Models;

use App\Traits\BelongsToSchool;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class OsmEvaluatorAssignment extends Model
{
    use HasFactory, BelongsToSchool;

    protected $table = 'osm_evaluator_assignments';

    protected $fillable = [
        'school_id',
        'osm_session_id',
        'staff_id',
        'assigned_count',
        'completed_count',
        'status',
        'assigned_at',
        'completed_at',
    ];

    protected $casts = [
        'assigned_at'  => 'datetime',
        'completed_at' => 'datetime',
    ];

    public function session() { return $this->belongsTo(OsmSession::class, 'osm_session_id'); }
    public function staff() { return $this->belongsTo(Staff::class); }
}
