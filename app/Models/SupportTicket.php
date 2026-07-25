<?php

namespace App\Models;

use App\Traits\BelongsToSchool;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A support query raised by a school (tenant) to the platform (superadmin).
 *
 * BelongsToSchool applies the global SchoolScope: a school admin sees only their
 * own school's tickets, the root superadmin sees every school's, and a restricted
 * (group/branch) superadmin sees only their managed schools' tickets — all handled
 * by the scope, no per-query filtering needed. IMPORTANT: never define booted()
 * here — doing so silently disables the scope + auto school_id (see BelongsToSchool).
 */
class SupportTicket extends Model
{
    use HasFactory, BelongsToSchool;

    protected $fillable = [
        'school_id', 'user_id', 'reference', 'subject', 'category',
        'priority', 'status', 'admin_unread', 'school_unread',
        'last_reply_at', 'last_reply_by', 'resolved_at', 'closed_at',
    ];

    protected $casts = [
        'last_reply_at' => 'datetime',
        'resolved_at'   => 'datetime',
        'closed_at'     => 'datetime',
        'admin_unread'  => 'integer',
        'school_unread' => 'integer',
    ];

    public const CATEGORIES = [
        'technical'       => 'Technical issue',
        'billing'         => 'Billing & subscription',
        'feature_request' => 'Feature request',
        'bug'             => 'Bug report',
        'account'         => 'Account & access',
        'other'           => 'Other',
    ];

    public const PRIORITIES = ['low', 'normal', 'high', 'urgent'];

    public const STATUSES = ['open', 'in_progress', 'resolved', 'closed'];

    // ── Relationships ────────────────────────────────────────────────────────

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function messages(): HasMany
    {
        return $this->hasMany(SupportTicketMessage::class)->orderBy('created_at');
    }

    public function latestMessage(): HasMany
    {
        return $this->hasMany(SupportTicketMessage::class)->latestOfMany();
    }

    // ── Helpers ──────────────────────────────────────────────────────────────

    /**
     * Generate the next human-friendly reference (TKT-000042). Runs outside the
     * SchoolScope so the sequence is globally unique, not per-tenant.
     */
    public static function nextReference(): string
    {
        $last = static::withoutGlobalScopes()->max('id');
        return 'TKT-' . str_pad((string) (((int) $last) + 1), 6, '0', STR_PAD_LEFT);
    }

    public function isOpenState(): bool
    {
        return in_array($this->status, ['open', 'in_progress'], true);
    }

    public function categoryLabel(): string
    {
        return self::CATEGORIES[$this->category] ?? ucfirst($this->category);
    }
}
