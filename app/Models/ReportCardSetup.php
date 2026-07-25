<?php

namespace App\Models;

use App\Traits\BelongsToSchool;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ReportCardSetup extends Model
{
    use HasFactory, BelongsToSchool;

    protected $fillable = [
        'school_id',
        'name',
        'template_id',
        'orientation',
        'is_published',
        'column_config',
        'style_config',
        'section_config',
    ];

    protected $casts = [
        'column_config'  => 'array',
        'style_config'   => 'array',
        'section_config' => 'array',
        'is_published'   => 'boolean',
    ];

    /**
     * Returns true if this setup has a custom column layout configured.
     */
    public function hasColumnConfig(): bool
    {
        return !empty($this->column_config);
    }

    /**
     * Get the exams included in this report card setup.
     */
    public function exams()
    {
        return $this->belongsToMany(Exam::class, 'report_card_exams')
            ->withPivot('weightage')
            ->orderByPivot('id', 'asc');
    }

    /**
     * Get the template used for this report card.
     */
    public function template()
    {
        return $this->belongsTo(Certificate::class, 'template_id');
    }
}
