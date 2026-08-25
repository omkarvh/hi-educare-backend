<?php

namespace App\Models\Survey;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A frozen aggregate for a survey (or one recurrence cycle). Created when an
 * admin "publishes" the report; the payload is the same structure the live
 * results page builds, so a published report renders identically without
 * re-querying the answers.
 */
class SurveyReportSnapshot extends Model
{
    use HasFactory;

    protected $fillable = [
        'survey_id', 'cycle_key', 'generated_at', 'payload', 'published_by', 'is_public',
    ];

    protected $casts = [
        'generated_at' => 'datetime',
        'payload'      => 'array',
        'is_public'    => 'boolean',
    ];

    public function survey(): BelongsTo
    {
        return $this->belongsTo(Survey::class);
    }

    public function publisher(): BelongsTo
    {
        return $this->belongsTo(User::class, 'published_by');
    }
}
