<?php

namespace App\Models\Survey;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/**
 * A polymorphic internal-audience entry for a survey: a Spatie Role, a
 * SchoolClass, a Section or an individual User. The publish step resolves every
 * target down to concrete users and creates one survey_invitation each.
 */
class SurveyTarget extends Model
{
    use HasFactory;

    protected $fillable = ['survey_id', 'targetable_type', 'targetable_id', 'audience'];

    public function survey(): BelongsTo
    {
        return $this->belongsTo(Survey::class);
    }

    public function targetable(): MorphTo
    {
        return $this->morphTo();
    }
}
