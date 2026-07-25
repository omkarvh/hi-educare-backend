<?php

namespace App\Models;

use App\Traits\BelongsToSchool;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use OwenIt\Auditing\Contracts\Auditable;

class OsmModerationLog extends Model implements Auditable
{
    use HasFactory, BelongsToSchool;
    use \OwenIt\Auditing\Auditable;

    protected $table = 'osm_moderation_logs';

    protected $fillable = [
        'school_id',
        'osm_answer_sheet_id',
        'osm_question_id',
        'moderation_level',
        'original_marks',
        'revised_marks',
        'moderator_id',
        'reason',
    ];

    protected $casts = [
        'original_marks'   => 'float',
        'revised_marks'    => 'float',
        'moderation_level' => 'integer',
    ];

    public function answerSheet() { return $this->belongsTo(OsmAnswerSheet::class, 'osm_answer_sheet_id'); }
    public function question() { return $this->belongsTo(OsmQuestion::class, 'osm_question_id'); }
    public function moderator() { return $this->belongsTo(Staff::class, 'moderator_id'); }
}
