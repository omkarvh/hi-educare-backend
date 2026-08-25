<?php

declare(strict_types=1);

namespace App\Models;

use App\Traits\BelongsToSchool;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use OwenIt\Auditing\Contracts\Auditable;

/**
 * Per-school gate pass policy — one row per school.
 *
 * Follows the QrAttendanceSetting shape: controllers ask GatePassDefaultsService for the
 * row and get an unsaved model carrying defaults when the school has none yet, so no
 * screen ever has to null-check.
 *
 * Must not declare booted() — BelongsToSchool owns it.
 */
class GatePassSetting extends Model implements Auditable
{
    use HasFactory;
    use \OwenIt\Auditing\Auditable;
    use BelongsToSchool;

    /** Parent consent modes. */
    public const CONSENT_NONE = 'none';
    public const CONSENT_OTP = 'otp';
    public const CONSENT_APP = 'app';
    public const CONSENT_EITHER = 'either';

    public const CONSENT_MODES = [
        self::CONSENT_NONE => 'Not required',
        self::CONSENT_OTP => 'OTP to guardian mobile',
        self::CONSENT_APP => 'Approve in parent app',
        self::CONSENT_EITHER => 'OTP or parent app',
    ];

    protected $fillable = [
        'school_id',
        'require_approval_student',
        'require_approval_staff',
        'parent_consent_mode',
        'require_escort_photo',
        'require_escort_id',
        'absent_before_time',
        'half_day_cutoff_time',
        'pass_validity_minutes',
        'allowed_gates',
        'enable_staff_passes',
        'enable_qr_verify',
        'notify_parent_on_approve',
        'notify_parent_on_exit',
    ];

    protected $casts = [
        'require_approval_student' => 'boolean',
        'require_approval_staff' => 'boolean',
        'require_escort_photo' => 'boolean',
        'require_escort_id' => 'boolean',
        'pass_validity_minutes' => 'integer',
        'allowed_gates' => 'array',
        'enable_staff_passes' => 'boolean',
        'enable_qr_verify' => 'boolean',
        'notify_parent_on_approve' => 'boolean',
        'notify_parent_on_exit' => 'boolean',
    ];

    /** Used when a school has no row yet — keep in sync with the migration defaults. */
    public const DEFAULTS = [
        'require_approval_student' => false,
        'require_approval_staff' => true,
        'parent_consent_mode' => self::CONSENT_OTP,
        'require_escort_photo' => false,
        'require_escort_id' => false,
        'absent_before_time' => '10:00:00',
        'half_day_cutoff_time' => '12:30:00',
        'pass_validity_minutes' => 120,
        'allowed_gates' => null,
        'enable_staff_passes' => true,
        'enable_qr_verify' => true,
        'notify_parent_on_approve' => true,
        'notify_parent_on_exit' => true,
    ];

    public function gates(): array
    {
        $gates = $this->allowed_gates ?? [];

        return ! empty($gates) ? $gates : ['Main Gate'];
    }

    public function requiresParentConsent(): bool
    {
        return $this->parent_consent_mode !== self::CONSENT_NONE;
    }

    /**
     * Attendance effect implied by the time a student actually walked out, used when the
     * reason does not pin one down.
     */
    public function effectForExitTime(\DateTimeInterface $exitAt): string
    {
        $time = $exitAt->format('H:i:s');

        if ($time < $this->absent_before_time) {
            return GatePass::EFFECT_ABSENT;
        }

        if ($time < $this->half_day_cutoff_time) {
            return GatePass::EFFECT_HALF_DAY;
        }

        return GatePass::EFFECT_NONE;
    }
}
