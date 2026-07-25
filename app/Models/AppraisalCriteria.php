<?php

namespace App\Models;

use App\Traits\BelongsToSchool;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AppraisalCriteria extends Model
{
    use HasFactory, BelongsToSchool;

    protected $table = 'appraisal_criteria';

    protected $fillable = [
        'school_id',
        'name',
        'description',
        'weight',
        'max_score',
        'category',
        'sort_order',
        'is_active',
    ];

    protected $casts = [
        'weight' => 'decimal:2',
        'max_score' => 'integer',
        'sort_order' => 'integer',
        'is_active' => 'boolean',
    ];
}
