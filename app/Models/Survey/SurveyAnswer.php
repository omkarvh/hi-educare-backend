<?php

namespace App\Models\Survey;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One row per answer — the analytics backbone. Only the column relevant to the
 * question type is populated (rating_value | option_ids | text_value | date_value).
 */
class SurveyAnswer extends Model
{
    use HasFactory;

    protected $fillable = [
        'response_id', 'question_id', 'rating_value', 'option_ids',
        'text_value', 'date_value',
    ];

    protected $casts = [
        'rating_value' => 'integer',
        'option_ids'   => 'array',
        'date_value'   => 'date',
    ];

    public function response(): BelongsTo
    {
        return $this->belongsTo(SurveyResponse::class, 'response_id');
    }

    public function question(): BelongsTo
    {
        return $this->belongsTo(SurveyQuestion::class, 'question_id');
    }
}
