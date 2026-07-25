<?php

declare(strict_types=1);

namespace App\Models;

use App\Traits\BelongsToSchool;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SchoolFullTemplate extends Model
{
    use HasFactory, BelongsToSchool;

    protected $table = 'school_full_templates';

    /** @var array<int, string> */
    protected $fillable = [
        'school_id',
        'name',
        'slug',
        'html_content',
        'is_active',
        'description',
    ];

    /** @var array<string, string> */
    protected $casts = [
        'is_active' => 'boolean',
    ];

    /**
     * Scope to find active template(s).
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    /**
     * The school that owns this template.
     */
    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }

    /**
     * Activate this template and deactivate all others for the same school.
     */
    public function activate(): void
    {
        static::withoutGlobalScopes()
            ->where('school_id', $this->school_id)
            ->where('is_active', true)
            ->update(['is_active' => false]);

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
