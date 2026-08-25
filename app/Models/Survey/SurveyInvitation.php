<?php

namespace App\Models\Survey;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

/**
 * One invitation per targeted user. The unique `token` is both the dedupe key
 * and the link the respondent follows (and, in P3, doubles as the public link).
 * responded_at is the single source of truth for "has this person answered".
 */
class SurveyInvitation extends Model
{
    use HasFactory;

    protected $fillable = [
        'survey_id', 'user_id', 'email', 'phone', 'token', 'cycle_key',
        'channel', 'sent_at', 'opened_at', 'responded_at',
    ];

    protected $casts = [
        'sent_at'      => 'datetime',
        'opened_at'    => 'datetime',
        'responded_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        // NOTE: this model is NOT BelongsToSchool (reached only via its scoped
        // survey), so defining booted() here is safe — no SchoolScope to clobber.
        static::creating(function (self $invitation) {
            if (empty($invitation->token)) {
                $invitation->token = self::newToken();
            }
        });
    }

    public static function newToken(): string
    {
        do {
            $token = Str::lower(Str::random(32));
        } while (self::where('token', $token)->exists());

        return $token;
    }

    public function survey(): BelongsTo
    {
        return $this->belongsTo(Survey::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function hasResponded(): bool
    {
        return $this->responded_at !== null;
    }
}
