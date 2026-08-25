<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One row per discovered image in the NSFW scan ledger.
 *
 * NOTE: deliberately NOT a BelongsToSchool model — the superadmin panel needs to
 * see every school's scans, and `school_id` is nullable (platform assets). The
 * school panel (Phase 3) scopes explicitly with forSchool().
 */
class NsfwScan extends Model
{
    protected $fillable = [
        'school_id', 'disk', 'path', 'sha256', 'source_key',
        'scannable_type', 'scannable_id', 'status', 'unsafe_score', 'labels',
        'engine', 'quarantine_path', 'scanned_at', 'reviewed_by', 'reviewed_at',
        'review_action', 'error',
    ];

    protected function casts(): array
    {
        return [
            'labels'       => 'array',
            'unsafe_score' => 'float',
            'scanned_at'   => 'datetime',
            'reviewed_at'  => 'datetime',
        ];
    }

    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    // ── Scopes ───────────────────────────────────────────────────────────────

    public function scopePending(Builder $q): Builder
    {
        return $q->where('status', 'pending');
    }

    /** Awaiting a human decision (auto-quarantined or flagged, not yet reviewed). */
    public function scopeNeedsReview(Builder $q): Builder
    {
        return $q->whereIn('status', ['flagged', 'quarantined'])->whereNull('reviewed_at');
    }

    public function scopeForSchool(Builder $q, int $schoolId): Builder
    {
        return $q->where('school_id', $schoolId);
    }
}
