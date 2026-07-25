<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A single typed component of an OnboardingTemplate. The {@see $payload} shape
 * depends on {@see $type}:
 *
 *   class_group   => { "classes": ["Class 1", ...], "sections": ["A", "B"] }
 *   subject_group => { "subjects": ["English", ...], "type": "compulsory" }
 *   grade_scale   => { "bands": [{"name":"A1","min":91,"max":100}, ...] }
 *   fee_type      => { "types": ["Tuition Fee", ...] }
 *   term_set      => { "session_format": "YYYY-YY", "terms": ["Term 1", ...] }
 */
class OnboardingTemplateItem extends Model
{
    public const TYPE_CLASS_GROUP   = 'class_group';
    public const TYPE_SUBJECT_GROUP = 'subject_group';
    public const TYPE_GRADE_SCALE   = 'grade_scale';
    public const TYPE_FEE_TYPE      = 'fee_type';
    public const TYPE_TERM_SET      = 'term_set';

    protected $fillable = [
        'onboarding_template_id',
        'type',
        'label',
        'icon',
        'payload',
        'sort_order',
    ];

    protected $casts = [
        'payload'    => 'array',
        'sort_order' => 'integer',
    ];

    public function template(): BelongsTo
    {
        return $this->belongsTo(OnboardingTemplate::class, 'onboarding_template_id');
    }
}
