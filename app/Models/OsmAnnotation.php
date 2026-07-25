<?php

namespace App\Models;

use App\Traits\BelongsToSchool;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class OsmAnnotation extends Model
{
    use HasFactory, BelongsToSchool;

    protected $table = 'osm_annotations';

    protected $fillable = [
        'school_id',
        'osm_answer_sheet_page_id',
        'osm_question_id',
        'type',
        'data',
        'created_by',
    ];

    protected $casts = [
        'data' => 'array',
    ];

    public function page() { return $this->belongsTo(OsmAnswerSheetPage::class, 'osm_answer_sheet_page_id'); }
    public function question() { return $this->belongsTo(OsmQuestion::class, 'osm_question_id'); }
    public function creator() { return $this->belongsTo(User::class, 'created_by'); }
}
