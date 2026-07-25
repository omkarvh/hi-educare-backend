<?php

namespace App\Models\KnowledgeBase;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class KbArticle extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'kb_articles';

    protected $fillable = [
        'school_id',
        'category_id',
        'author_id',
        'title',
        'slug',
        'content',
        'excerpt',
        'status',
        'visibility',
        'is_pinned',
        'view_count',
        'meta',
        'published_at',
    ];

    protected $casts = [
        'is_pinned'    => 'boolean',
        'view_count'   => 'integer',
        'meta'         => 'array',
        'published_at' => 'datetime',
    ];

    // =========================================================================
    // BOOT
    // =========================================================================

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($article) {
            if (empty($article->slug)) {
                $article->slug = Str::slug($article->title);
            }
            if ($article->status === 'published' && empty($article->published_at)) {
                $article->published_at = now();
            }
        });

        static::updating(function ($article) {
            if ($article->isDirty('status') && $article->status === 'published' && empty($article->published_at)) {
                $article->published_at = now();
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

    public function category(): BelongsTo
    {
        return $this->belongsTo(KbCategory::class, 'category_id');
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_id');
    }

    public function attachments(): HasMany
    {
        return $this->hasMany(KbArticleAttachment::class, 'article_id');
    }

    public function tags(): BelongsToMany
    {
        return $this->belongsToMany(KbTag::class, 'kb_article_tag', 'article_id', 'tag_id');
    }

    public function feedback(): HasMany
    {
        return $this->hasMany(KbArticleFeedback::class, 'article_id');
    }

    // =========================================================================
    // SCOPES
    // =========================================================================

    /**
     * Scope to global (platform-level) articles only.
     */
    public function scopeGlobal($query)
    {
        return $query->whereNull('school_id');
    }

    /**
     * Scope to a specific school's articles (includes global published).
     */
    public function scopeForSchool($query, int $schoolId)
    {
        return $query->where(function ($q) use ($schoolId) {
            $q->where('school_id', $schoolId)
              ->orWhere(function ($q2) {
                  $q2->whereNull('school_id')->where('status', 'published');
              });
        });
    }

    /**
     * Scope to only school-owned articles (excludes global).
     */
    public function scopeOwnedBySchool($query, int $schoolId)
    {
        return $query->where('school_id', $schoolId);
    }

    /**
     * Published articles only.
     */
    public function scopePublished($query)
    {
        return $query->where('status', 'published');
    }

    /**
     * Filter by visibility level.
     */
    public function scopeVisibleTo($query, string $role)
    {
        return match ($role) {
            'admin'   => $query,
            'staff'   => $query->whereIn('visibility', ['public', 'staff']),
            'parent'  => $query->whereIn('visibility', ['public', 'parent']),
            default   => $query->where('visibility', 'public'),
        };
    }

    /**
     * FULLTEXT search across title, content, and excerpt.
     */
    public function scopeSearch($query, string $searchTerm)
    {
        if (empty(trim($searchTerm))) {
            return $query;
        }

        $escaped = addslashes(trim($searchTerm));

        return $query->whereRaw(
            "MATCH(title, content, excerpt) AGAINST(? IN BOOLEAN MODE)",
            [$escaped . '*']
        );
    }

    /**
     * Pinned articles first, then by published_at.
     */
    public function scopeDefaultOrder($query)
    {
        return $query->orderByDesc('is_pinned')->orderByDesc('published_at');
    }

    // =========================================================================
    // HELPERS
    // =========================================================================

    public function isGlobal(): bool
    {
        return is_null($this->school_id);
    }

    public function isPublished(): bool
    {
        return $this->status === 'published';
    }

    public function isDraft(): bool
    {
        return $this->status === 'draft';
    }

    /**
     * Increment view count (debounced per session in controller).
     */
    public function incrementViewCount(): void
    {
        $this->increment('view_count');
    }

    /**
     * Get the helpful percentage from feedback.
     */
    public function getHelpfulPercentageAttribute(): ?float
    {
        $total = $this->feedback()->count();
        if ($total === 0) {
            return null;
        }
        $helpful = $this->feedback()->where('is_helpful', true)->count();
        return round(($helpful / $total) * 100, 1);
    }

    /**
     * Get a short excerpt (auto-generate if not set).
     */
    public function getShortExcerptAttribute(): string
    {
        if (!empty($this->excerpt)) {
            return Str::limit($this->excerpt, 150);
        }
        return Str::limit(strip_tags($this->content), 150);
    }
}
