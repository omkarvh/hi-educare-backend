<?php

namespace App\Models;

use App\Traits\BelongsToSchool;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class MarksheetPreset extends Model
{
    use HasFactory;

    protected $fillable = [
        'school_id',
        'name',
        'description',
        'column_config',
        'style_config',
        'section_config',
        'is_system',
        'orientation',
    ];

    protected $casts = [
        'column_config'  => 'array',
        'style_config'   => 'array',
        'section_config' => 'array',
        'is_system'      => 'boolean',
    ];

    /**
     * Scope: get all presets available to a school —
     * system presets (school_id IS NULL) + school's own presets.
     */
    public function scopeAvailableFor($query, int $schoolId)
    {
        return $query->where(function ($q) use ($schoolId) {
            $q->whereNull('school_id')
                ->orWhere('school_id', $schoolId);
        });
    }
}
