<?php

namespace App\Models\Survey;

use App\Enums\Survey\FeedbackPriority;
use App\Enums\Survey\FeedbackStatus;
use App\Models\User;
use App\Traits\BelongsToSchool;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A piece of feedback someone has decided to act on. Tied to a response, or a
 * survey, or standing alone as a theme. BelongsToSchool makes the triage board
 * tenant-scoped; never define booted() here (see the trait).
 */
class FeedbackAction extends Model
{
    use HasFactory, BelongsToSchool;

    protected $table = 'feedback_actions';

    protected $fillable = [
        'school_id', 'survey_id', 'response_id', 'title',
        'status', 'priority', 'assigned_to', 'created_by',
        'tags', 'internal_notes', 'resolved_at',
    ];

    protected $casts = [
        'status'      => FeedbackStatus::class,
        'priority'    => FeedbackPriority::class,
        'tags'        => 'array',
        'resolved_at' => 'datetime',
    ];

    public function survey(): BelongsTo
    {
        return $this->belongsTo(Survey::class);
    }

    public function response(): BelongsTo
    {
        return $this->belongsTo(SurveyResponse::class, 'response_id');
    }

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function scopeOpen($query)
    {
        return $query->whereNotIn('status', [FeedbackStatus::Actioned->value, FeedbackStatus::Dismissed->value]);
    }
}
