<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;

class LandingPageFullTemplate extends Model
{
    use HasFactory;

    protected $table = 'landing_page_full_templates';

    protected $fillable = [
        'name',
        'slug',
        'html_content',
        'is_active',
        'description',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    /**
     * Scope to find the currently active template.
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    /**
     * Activate this template and deactivate all others.
     */
    public function activate(): void
    {
        // Deactivate all templates first
        static::where('is_active', true)->update(['is_active' => false]);

        // Activate this one
        $this->update(['is_active' => true]);
    }

    /**
     * Deactivate this template.
     */
    public function deactivate(): void
    {
        $this->update(['is_active' => false]);
    }
}
