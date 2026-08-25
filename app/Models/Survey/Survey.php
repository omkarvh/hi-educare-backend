<?php

namespace App\Models\Survey;

use App\Enums\Survey\AudienceType;
use App\Enums\Survey\SurveyKind;
use App\Enums\Survey\SurveyStatus;
use App\Models\AcademicSession;
use App\Models\User;
use App\Traits\BelongsToSchool;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * A survey / poll / feedback form — all one engine (see SurveyKind).
 *
 * BelongsToSchool applies the global SchoolScope + auto school_id. IMPORTANT:
 * never define booted() here — it silently disables the scope (see the trait).
 */
class Survey extends Model
{
    use HasFactory, BelongsToSchool, SoftDeletes;

    protected $fillable = [
        'school_id', 'academic_session_id', 'created_by',
        'kind', 'title', 'description', 'cover_image',
        'is_anonymous', 'status', 'audience_type', 'public_token',
        'opens_at', 'closes_at', 'allow_resubmit', 'force_popup',
        'report_visibility', 'settings', 'recurrence', 'published_at',
    ];

    protected $casts = [
        'kind'          => SurveyKind::class,
        'status'        => SurveyStatus::class,
        'audience_type' => AudienceType::class,
        'is_anonymous'  => 'boolean',
        'allow_resubmit' => 'boolean',
        'force_popup'   => 'boolean',
        'opens_at'      => 'datetime',
        'closes_at'     => 'datetime',
        'published_at'  => 'datetime',
        'settings'      => 'array',
        'recurrence'    => 'array',
    ];

    // ── Relationships ────────────────────────────────────────────────────────

    public function academicSession(): BelongsTo
    {
        return $this->belongsTo(AcademicSession::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function questions(): HasMany
    {
        return $this->hasMany(SurveyQuestion::class)->orderBy('order');
    }

    public function targets(): HasMany
    {
        return $this->hasMany(SurveyTarget::class);
    }

    public function invitations(): HasMany
    {
        return $this->hasMany(SurveyInvitation::class);
    }

    public function responses(): HasMany
    {
        return $this->hasMany(SurveyResponse::class);
    }

    public function reportSnapshots(): HasMany
    {
        return $this->hasMany(SurveyReportSnapshot::class)->latest('generated_at');
    }

    public function feedbackActions(): HasMany
    {
        return $this->hasMany(FeedbackAction::class);
    }

    // ── Scopes ───────────────────────────────────────────────────────────────

    /** Scope to one academic session; pass null (ALL mode) to skip filtering. */
    public function scopeForSession($query, ?int $sessionId)
    {
        return $sessionId ? $query->where('academic_session_id', $sessionId) : $query;
    }

    public function scopeLive($query)
    {
        return $query->where('status', SurveyStatus::Published->value);
    }

    // ── Helpers ──────────────────────────────────────────────────────────────

    /** Only answerable questions (excludes section headings). */
    public function answerableQuestions()
    {
        return $this->questions->filter(fn (SurveyQuestion $q) => $q->type->isAnswerable());
    }

    public function isOpen(): bool
    {
        if ($this->status !== SurveyStatus::Published) {
            return false;
        }
        $now = now();
        if ($this->opens_at && $this->opens_at->isFuture()) {
            return false;
        }
        if ($this->closes_at && $this->closes_at->isPast()) {
            return false;
        }
        return true;
    }

    /** Once any response exists the anonymity flag can no longer be flipped. */
    public function isLocked(): bool
    {
        return $this->status !== SurveyStatus::Draft || $this->responses()->exists();
    }

    public function isPoll(): bool
    {
        return $this->kind === SurveyKind::Poll;
    }

    /** Does this survey accept responses over a public (no-login) link? */
    public function hasPublicChannel(): bool
    {
        return $this->audience_type instanceof AudienceType && $this->audience_type->hasPublicChannel();
    }

    /** Generate the public share token if the audience needs one and it's missing. */
    public function ensurePublicToken(): void
    {
        if ($this->hasPublicChannel() && empty($this->public_token)) {
            do {
                $token = \Illuminate\Support\Str::lower(\Illuminate\Support\Str::random(32));
            } while (static::withoutGlobalScopes()->where('public_token', $token)->exists());

            $this->forceFill(['public_token' => $token])->save();
        }
    }

    public function publicUrl(): ?string
    {
        return $this->public_token ? url('/sv/' . $this->public_token) : null;
    }

    /** Is one response per device enforced on the public link? */
    public function onePerDevice(): bool
    {
        return (bool) ($this->settings['one_per_device'] ?? true);
    }
}
