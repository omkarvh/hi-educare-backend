<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class BlogPost extends Model
{
    use HasFactory;

    protected $fillable = [
        'title',
        'slug',
        'excerpt',
        'content',
        'featured_image',
        'category_id',
        'author_id',
        'tags',
        'seo_title',
        'seo_description',
        'seo_keywords',
        'reading_time',
        'views_count',
        'is_published',
        'published_at',
    ];

    protected $casts = [
        'tags' => 'array',
        'is_published' => 'boolean',
        'published_at' => 'datetime',
        'reading_time' => 'integer',
        'views_count' => 'integer',
    ];

    protected static function boot(): void
    {
        parent::boot();

        static::creating(function (self $post): void {
            if (empty($post->slug)) {
                $post->slug = Str::slug($post->title);
            }
            $post->reading_time = self::calculateReadingTime($post->content);
        });

        static::updating(function (self $post): void {
            if (empty($post->slug)) {
                $post->slug = Str::slug($post->title);
            }
            if ($post->isDirty('content')) {
                $post->reading_time = self::calculateReadingTime($post->content);
            }
        });
    }

    /**
     * Calculate reading time in minutes from HTML content.
     */
    public static function calculateReadingTime(?string $htmlContent): int
    {
        if (empty($htmlContent)) {
            return 1;
        }
        $wordCount = str_word_count(strip_tags($htmlContent));
        $minutes = (int) ceil($wordCount / 200); // ~200 words per minute
        return max(1, $minutes);
    }

    /**
     * @return BelongsTo<BlogCategory, self>
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(BlogCategory::class, 'category_id');
    }

    /**
     * @return BelongsTo<\App\Models\User, self>
     */
    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_id');
    }

    /**
     * Scope: published posts (is_published=true AND published_at <= now).
     */
    public function scopePublished(\Illuminate\Database\Eloquent\Builder $query): \Illuminate\Database\Eloquent\Builder
    {
        return $query->where('is_published', true)
            ->where(function (\Illuminate\Database\Eloquent\Builder $q): void {
                $q->whereNull('published_at')
                  ->orWhere('published_at', '<=', now());
            });
    }

    /**
     * Scope: draft posts.
     */
    public function scopeDraft(\Illuminate\Database\Eloquent\Builder $query): \Illuminate\Database\Eloquent\Builder
    {
        return $query->where('is_published', false);
    }

    /**
     * Increment view count (without triggering model events).
     */
    public function incrementViews(): void
    {
        $this->increment('views_count');
    }

    /**
     * Get the effective SEO title.
     */
    public function getSeoTitleEffectiveAttribute(): string
    {
        return $this->seo_title ?: $this->title;
    }

    /**
     * Get the effective meta description.
     */
    public function getMetaDescriptionEffectiveAttribute(): string
    {
        return $this->seo_description ?: ($this->excerpt ?: Str::limit(strip_tags($this->content ?? ''), 160));
    }

    /**
     * Get featured image URL.
     */
    public function getFeaturedImageUrlAttribute(): ?string
    {
        return $this->featured_image ? \App\Support\Media::url($this->featured_image) : null;
    }
}
