<?php

declare(strict_types=1);

namespace App\Services\Cctv;

use App\Models\School\BiometricDevice;

/**
 * The outcome of one access question, with the REASON attached.
 *
 * The reason is not decoration. A parent who is denied because the school has
 * not enabled the feature, because the camera is not opted in, because it is
 * 8pm, or because they have not accepted the policy needs four different
 * screens — and a denial that cannot explain itself becomes a support ticket.
 * Codes are stable; messages are what the UI shows.
 */
final class CctvAccessDecision
{
    public const ALLOWED = 'allowed';
    public const SCHOOL_DISABLED = 'school_disabled';
    public const NOT_PARENT_VIEWABLE = 'not_parent_viewable';
    public const NOT_YOUR_CLASS = 'not_your_class';
    public const OUTSIDE_HOURS = 'outside_hours';
    public const CONSENT_REQUIRED = 'consent_required';
    public const NO_STREAM = 'no_stream';
    public const OFFLINE = 'offline';
    public const FORBIDDEN = 'forbidden';

    private function __construct(
        public readonly bool $allowed,
        public readonly string $code,
        public readonly string $message,
        public readonly ?BiometricDevice $camera = null,
    ) {
    }

    public static function allow(BiometricDevice $camera): self
    {
        return new self(true, self::ALLOWED, 'Live view available.', $camera);
    }

    public static function deny(string $code, string $message, ?BiometricDevice $camera = null): self
    {
        return new self(false, $code, $message, $camera);
    }

    /**
     * The HTTP status a denial should surface as.
     *
     * 403 for "you are not allowed", 422 for "the camera cannot serve video".
     * Never 404 for a camera that exists but is closed to this viewer — the
     * parent knows their child's classroom exists, so hiding it only confuses.
     * (Cross-tenant and non-camera lookups still 404, upstream of this class.)
     */
    public function status(): int
    {
        return $this->code === self::NO_STREAM ? 422 : 403;
    }
}
