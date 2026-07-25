<?php

namespace App\Models;

use App\Traits\BelongsToSchool;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class OsmQuestion extends Model
{
    use HasFactory, BelongsToSchool;

    protected $table = 'osm_questions';

    protected $fillable = [
        'school_id',
        'osm_session_id',
        'question_number',
        'question_label',
        'question_text',
        'max_marks',
        'min_marks',
        'is_compulsory',
        'parent_question_id',
        'group_label',
        'choose_count',
        'sort_order',
    ];

    protected $casts = [
        'max_marks'     => 'float',
        'min_marks'     => 'float',
        'is_compulsory' => 'boolean',
    ];

    public function session() { return $this->belongsTo(OsmSession::class, 'osm_session_id'); }
    public function parent() { return $this->belongsTo(OsmQuestion::class, 'parent_question_id'); }
    public function children() { return $this->hasMany(OsmQuestion::class, 'parent_question_id'); }
    public function marks() { return $this->hasMany(OsmMark::class, 'osm_question_id'); }
}
