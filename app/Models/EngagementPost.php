<?php

declare(strict_types=1);

namespace App\Models;

use App\Traits\BelongsToSchool;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * The one publishable entity of the Engagement & Creatives module. `kind`
 * discriminates the brochure features; nothing else forks. Surfaced on the
 * parent/staff app home through a single feed endpoint (Phase 3).
 *
 * NOTE: deliberately NO booted() override — defining booted() on a
 * BelongsToSchool model silently drops the SchoolScope + auto school_id
 * (cross-tenant leak). Use the trait's hooks or static helpers instead.
 */
class EngagementPost extends Model
{
    use HasFactory, BelongsToSchool, SoftDeletes;

    public const KINDS = ['thought', 'ticker', 'slider', 'story', 'popup', 'banner', 'voice'];

    protected $fillable = [
        'school_id', 'kind', 'title', 'body', 'media_path', 'media_mime', 'link_url',
        'certificate_id', 'audience', 'starts_at', 'ends_at', 'priority',
        'is_published', 'notify_on_publish', 'social_posted_to', 'created_by',
    ];

    protected $casts = [
        'audience'          => 'array',
        'social_posted_to'  => 'array',
        'starts_at'         => 'datetime',
        'ends_at'           => 'datetime',
        'priority'          => 'integer',
        'is_published'      => 'boolean',
        'notify_on_publish' => 'boolean',
    ];

    public function certificate(): BelongsTo
    {
        return $this->belongsTo(Certificate::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Published and inside its [starts_at, ends_at] window right now. Used by
     * the app feed endpoint; time comparison is left to the caller's timezone.
     */
    public function scopeLive($query)
    {
        $now = now();

        return $query->where('is_published', true)
            ->where(function ($q) use ($now) {
                $q->whereNull('starts_at')->orWhere('starts_at', '<=', $now);
            })
            ->where(function ($q) use ($now) {
                $q->whereNull('ends_at')->orWhere('ends_at', '>=', $now);
            });
    }

    public function scopeOfKind($query, string $kind)
    {
        return $query->where('kind', $kind);
    }
}
