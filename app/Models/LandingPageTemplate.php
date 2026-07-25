<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class LandingPageTemplate extends Model
{
    use HasFactory;

    /** @var array<int, string> */
    protected $fillable = [
        'name',
        'slug',
        'description',
        'thumbnail',
        'color_presets',
        'default_sections',
        'is_active',
    ];

    /** @var array<string, string> */
    protected $casts = [
        'color_presets'    => 'array',
        'default_sections' => 'array',
        'is_active'        => 'boolean',
    ];

    /**
     * Get all school configs using this template.
     */
    public function schoolConfigs(): HasMany
    {
        return $this->hasMany(SchoolLandingConfig::class);
    }

    /**
     * Scope: only active templates.
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /**
     * Get the count of schools actively using this template.
     */
    public function getUsageCountAttribute(): int
    {
        return $this->schoolConfigs()->where('is_enabled', true)->count();
    }
}
