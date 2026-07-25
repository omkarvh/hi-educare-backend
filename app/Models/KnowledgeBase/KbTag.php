<?php

namespace App\Models\KnowledgeBase;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Str;

class KbTag extends Model
{
    protected $table = 'kb_tags';

    protected $fillable = [
        'school_id',
        'name',
        'slug',
    ];

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($tag) {
            if (empty($tag->slug)) {
                $tag->slug = Str::slug($tag->name);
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

    public function articles(): BelongsToMany
    {
        return $this->belongsToMany(KbArticle::class, 'kb_article_tag', 'tag_id', 'article_id');
    }

    // =========================================================================
    // SCOPES
    // =========================================================================

    public function scopeGlobal($query)
    {
        return $query->whereNull('school_id');
    }

    public function scopeForSchool($query, int $schoolId)
    {
        return $query->where(function ($q) use ($schoolId) {
            $q->where('school_id', $schoolId)->orWhereNull('school_id');
        });
    }
}
