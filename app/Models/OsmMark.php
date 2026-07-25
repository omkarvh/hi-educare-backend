<?php

namespace App\Models;

use App\Traits\BelongsToSchool;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use OwenIt\Auditing\Contracts\Auditable;

class OsmMark extends Model implements Auditable
{
    use HasFactory, BelongsToSchool;
    use \OwenIt\Auditing\Auditable;

    protected $table = 'osm_marks';

    protected $fillable = [
        'school_id',
        'osm_answer_sheet_id',
        'osm_question_id',
        'marks_awarded',
        'evaluator_id',
        'comment',
    ];

    protected $casts = [
        'marks_awarded' => 'float',
    ];

    public function answerSheet() { return $this->belongsTo(OsmAnswerSheet::class, 'osm_answer_sheet_id'); }
    public function question() { return $this->belongsTo(OsmQuestion::class, 'osm_question_id'); }
    public function evaluator() { return $this->belongsTo(Staff::class, 'evaluator_id'); }
}
