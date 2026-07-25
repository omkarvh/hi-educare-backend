<?php

namespace App\Models\KnowledgeBase;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class KbCategory extends Model
{
    use HasFactory;

    protected $table = 'kb_categories';

    protected $fillable = [
        'school_id',
        'parent_id',
        'name',
        'slug',
        'icon',
        'description',
        'sort_order',
        'is_active',
        'visibility',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'sort_order' => 'integer',
    ];

    // =========================================================================
    // BOOT
    // =========================================================================

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($category) {
            if (empty($category->slug)) {
                $category->slug = Str::slug($category->name);
            }
        });
    }

    // =========================================================================
    // RELATIONSHIPS
    // =========================================================================

    public function school(): BelongsTo
    {
        return $this->belongsTo(\App\Models\School::class);
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id')->orderBy('sort_order');
    }

    public function articles(): HasMany
    {
        return $this->hasMany(KbArticle::class, 'category_id');
    }

    // =========================================================================
    // SCOPES
    // =========================================================================

    /**
     * Scope to global (platform-level) categories only.
     */
    public function scopeGlobal($query)
    {
        return $query->whereNull('school_id');
    }

    /**
     * Scope to a specific school's categories (includes global).
     */
    public function scopeForSchool($query, int $schoolId)
    {
        return $query->where(function ($q) use ($schoolId) {
            $q->where('school_id', $schoolId)
              ->orWhereNull('school_id');
        });
    }

    /**
     * Scope to only school-owned categories (excludes global).
     */
    public function scopeOwnedBySchool($query, int $schoolId)
    {
        return $query->where('school_id', $schoolId);
    }

    /**
     * Scope to active categories.
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /**
     * Scope to root categories (no parent).
     */
    public function scopeRoots($query)
    {
        return $query->whereNull('parent_id');
    }

    /**
     * Filter by visibility level.
     */
    public function scopeVisibleTo($query, string $role)
    {
        return match ($role) {
            'admin'   => $query, // admin sees all
            'staff'   => $query->whereIn('visibility', ['public', 'staff']),
            'parent'  => $query->whereIn('visibility', ['public', 'parent']),
            default   => $query->where('visibility', 'public'),
        };
    }

    // =========================================================================
    // HELPERS
    // =========================================================================

    public function isGlobal(): bool
    {
        return is_null($this->school_id);
    }

    public function getPublishedArticleCount(): int
    {
        return $this->articles()->where('status', 'published')->count();
    }
}
