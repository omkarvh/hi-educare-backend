<?php

namespace App\Models;

use App\Traits\BelongsToSchool;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class OsmAnswerSheetPage extends Model
{
    use HasFactory, BelongsToSchool;

    protected $table = 'osm_answer_sheet_pages';

    protected $fillable = [
        'school_id',
        'osm_answer_sheet_id',
        'page_number',
        'source_type',
        'image_path',
    ];

    protected $casts = [
        'page_number' => 'integer',
    ];

    public function answerSheet() { return $this->belongsTo(OsmAnswerSheet::class, 'osm_answer_sheet_id'); }
    public function annotations() { return $this->hasMany(OsmAnnotation::class, 'osm_answer_sheet_page_id'); }
}
