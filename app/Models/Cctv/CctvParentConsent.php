<?php

declare(strict_types=1);

namespace App\Models\Cctv;

use App\Models\User;
use App\Traits\BelongsToSchool;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A parent's acknowledgement of the school's camera-viewing policy.
 *
 * Required before the first live view when the school leaves
 * `cctv_parent_consent_required` on (the default). It exists because a parent
 * watching a classroom is also watching other people's children, and the school
 * needs to be able to show that each viewer was told the rules — live only, no
 * recording, no export, viewing is logged.
 *
 * Versioned: bumping POLICY_VERSION invalidates every existing acknowledgement
 * and re-prompts, so a materially changed policy is never silently inherited
 * from an older one.
 */
class CctvParentConsent extends Model
{
    use BelongsToSchool;

    /**
     * Bump this when the policy text changes materially. Every parent will be
     * asked to acknowledge again before their next view.
     */
    public const POLICY_VERSION = 1;

    protected $fillable = [
        'school_id',
        'user_id',
        'policy_version',
        'accepted_at',
        'revoked_at',
        'ip_address',
        'user_agent',
    ];

    protected $casts = [
        'policy_version' => 'integer',
        'accepted_at'    => 'datetime',
        'revoked_at'     => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** Has this user accepted the CURRENT policy version and not withdrawn it? */
    public static function isAcceptedBy(User $user): bool
    {
        return static::query()
            ->where('user_id', $user->id)
            ->where('policy_version', static::POLICY_VERSION)
            ->whereNull('revoked_at')
            ->exists();
    }

    public static function accept(User $user, ?string $ip = null, ?string $userAgent = null): self
    {
        return static::updateOrCreate(
            [
                'school_id'      => $user->school_id,
                'user_id'        => $user->id,
                'policy_version' => static::POLICY_VERSION,
            ],
            [
                'accepted_at' => now(),
                'revoked_at'  => null,
                'ip_address'  => $ip,
                'user_agent'  => $userAgent ? mb_substr($userAgent, 0, 512) : null,
            ]
        );
    }
}
