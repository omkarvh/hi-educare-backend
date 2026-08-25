<?php

namespace App\Models;

use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\Permission\Traits\HasRoles;
use Laravel\Sanctum\HasApiTokens;
use OwenIt\Auditing\Contracts\Auditable;

use App\Traits\BelongsToSchool;
use Illuminate\Auth\MustVerifyEmail as MustVerifyEmailTrait;

class User extends Authenticatable implements Auditable, MustVerifyEmail
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasApiTokens, HasFactory, Notifiable, HasRoles, MustVerifyEmailTrait, BelongsToSchool;
    use \OwenIt\Auditing\Auditable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'bound_device_uuid',
        'user_type',
        'is_restricted_admin',
        'school_id',
        'dashboard_usage',
        'dashboard_layout',
    ];

    /**
     * The attributes that are hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Attributes excluded from the audit trail. $hidden does NOT apply to
     * auditing — without this list every "remember me" login logged the live
     * session token in plaintext (readable by school admins) and every page
     * visit logged a dashboard_usage JSON diff, flooding the audits table.
     *
     * @var list<string>
     */
    protected $auditExclude = [
        'password',
        'remember_token',
        'otp',
        'otp_expires_at',
        'otp_locked_until',
        'dashboard_usage',
        'dashboard_layout',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'school_id' => 'integer',
            'email_verified_at' => 'datetime',
            'otp_expires_at' => 'datetime',
            'otp_locked_until' => 'datetime',
            'otp' => 'string',
            'password' => 'hashed',
            'dashboard_usage' => 'array',
            'dashboard_layout' => 'array',
            'parent_pinned_features' => 'array',
        ];
    }

    // =========================================================================
    // RELATIONSHIPS
    // =========================================================================

    /**
     * NEW: Get the school that the user belongs to.
     */
    public function school()
    {
        return $this->belongsTo(School::class);
    }

    /**
     * Get the staff record associated with the user.
     */
    public function staff()
    {
        return $this->hasOne(Staff::class);
    }

    /**
     * Whether this user is barred from logging in because their staff
     * employment has ended (suspended / resigned / terminated).
     *
     * Users with no staff record — e.g. the main school admin — are never
     * blocked here. The staff row is read without the tenant global scope
     * because `school_id` context is not yet established during login, and
     * `user_id` already uniquely identifies the single staff record.
     */
    public function isAccessRevoked(): bool
    {
        $staff = Staff::withoutGlobalScopes()
            ->where('user_id', $this->id)
            ->first(['id', 'status']);

        return $staff !== null && $staff->isLoginBlocked();
    }

    /**
     * NEW: Get the student record associated with the user (for parent/student logins).
     */
    public function student()
    {
        return $this->hasOne(Student::class);
    }

    /**
     * Get the children associated with the parent user.
     */
    public function children()
    {
        return $this->hasMany(Student::class, 'guardian_email', 'email');
    }

    /**
     * NEW: Get FCM Device Tokens for the user.
     */
    public function fcmDeviceTokens()
    {
        return $this->hasMany(FcmDeviceToken::class);
    }

    /**
     * Get the active face vector enrollment for face login.
     */
    public function faceVector(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(FaceVector::class)->where('is_active', true);
    }

    /**
     * Get the schools managed by this superadmin (if restricted).
     */
    public function managedSchools()
    {
        return $this->belongsToMany(School::class, 'managed_schools');
    }

    // =========================================================================
    // NOTIFICATION ROUTING
    // =========================================================================

    /**
     * Route notifications for the Twilio channel.
     */
    public function routeNotificationForTwilio($notification)
    {
        // If the user is a staff member
        if ($this->staff && $this->staff->phone) {
            return $this->staff->phone;
        }

        // If the user is a parent/student
        if ($this->student && $this->student->parent_phone) {
            return $this->student->parent_phone;
        }

        return null; // No phone number found
    }

    /**
     * Route notifications for the Telegram channel.
     * For superadmin users, routes to the platform-wide bot.
     * For school users, routes to their school's bot.
     *
     * @return array{token: string, chat_id: string}|null
     */
    public function routeNotificationForTelegram(mixed $notification = null): ?array
    {
        // Superadmin: use platform-level Telegram config from settings table
        if ($this->user_type === 'superadmin') {
            $config = app(\App\Services\TelegramService::class)->getSuperadminConfig();

            if ($config['enabled'] && !empty($config['bot_token']) && !empty($config['chat_id'])) {
                return [
                    'token'   => $config['bot_token'],
                    'chat_id' => $config['chat_id'],
                ];
            }

            return null;
        }

        // School users: delegate to their school's config
        if ($this->school) {
            return $this->school->routeNotificationForTelegram($notification);
        }

        return null;
    }

    // =========================================================================
    // HELPER METHODS - ADD THIS FUNCTION
    // =========================================================================

    /**
     * Check if the user is associated with a school.
     *
     * @return bool
     */
    public function isSchoolUser(): bool
    {
        // This logic aligns with your IsSchoolUser middleware.
        return !is_null($this->school_id);
    }

    /**
     * Check if the user is a school admin or superadmin.
     *
     * @return bool
     */
    public function isSchoolAdmin(): bool
    {
        return in_array($this->user_type, ['school_admin', 'superadmin']) || $this->hasRole('school_admin');
    }

    /**
     * Specifies the email address for notifications.
     * Prevents sending to pseudo-usernames (e.g., ADM101) or non-existent domains.
     */
    public function routeNotificationForMail($notification): ?string
    {
        if ($this->isDeliverable($this->email)) {
            return $this->email;
        }

        return null;
    }

    /**
     * Helper to verify if the user's email is a real, deliverable address.
     */
    public function isDeliverable($email): bool
    {
        if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->logDeliverabilityFailure($email, 'Invalid Format');
            return false;
        }

        // Logic to ignore pseudo-usernames (e.g. ADM101) that aren't real emails
        // Real emails typically have at least one dot in the domain part
        if (!str_contains($email, '.')) {
            $this->logDeliverabilityFailure($email, 'Invalid Domain Structure');
            return false;
        }

        // DNS/MX Verification for SaaS reliability
        $domain = substr(strrchr($email, "@"), 1);
        $isDnsValid = checkdnsrr($domain, "MX") || checkdnsrr($domain, "A");

        if (!$isDnsValid) {
            $this->logDeliverabilityFailure($email, 'DNS/MX Record Missing');
        }

        return $isDnsValid;
    }

    /**
     * Log deliverability failures for reporting.
     */
    protected function logDeliverabilityFailure($email, $reason)
    {
        try {
            $schoolId = $this->school_id ?? null;

            // If school_id is missing on User, try to get from relationships
            if (!$schoolId) {
                if ($this->student) {
                    $schoolId = $this->student->school_id;
                } elseif ($this->staff) {
                    $schoolId = $this->staff->school_id;
                }
            }

            if (!$schoolId) {
                return;
            }

            $notificationClass = null;
            $backtrace = debug_backtrace(DEBUG_BACKTRACE_IGNORE_ARGS, 15);
            foreach ($backtrace as $frame) {
                if (isset($frame['class'])) {
                    // Check if the class is a subclass of Notification but NOT a Channel class
                    if (is_subclass_of($frame['class'], \Illuminate\Notifications\Notification::class) && !str_contains($frame['class'], 'Channel')) {
                        $notificationClass = $frame['class'];
                        break;
                    }
                }
            }

            \App\Models\NotificationDeliverabilityLog::create([
                'school_id' => $schoolId,
                'notifiable_type' => get_class($this),
                'notifiable_id' => $this->id,
                'recipient_email' => $email,
                'status' => 'skipped',
                'reason' => $reason,
                'notification_class' => $notificationClass,
            ]);
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::error("Failed to log deliverability failure: " . $e->getMessage());
        }
    }

    /**
     * Specifies the phone number for SMS/WhatsApp notifications.
     * This is the central routing logic.
     */
    /**
     * Get the user's full name.
     * Currently alias for name, but allows for future separation of first/last name.
     */
    public function getFullNameAttribute(): string
    {
        return $this->name;
    }

    public function routeNotificationForSms($notification): ?string
    {
        // 1. If staff member, priority to staff phone
        if ($this->staff && !empty($this->staff->phone)) {
            return $this->staff->phone;
        }

        // 2. If parent account, find the first child's contact fields
        if ($this->user_type === 'parent') {
            $child = $this->children()->first();
            if ($child) {
                return $child->guardian_phone
                    ?? $child->father_phone
                    ?? $child->mother_phone
                    ?? $child->student_phone;
            }
        }

        // 3. If student account, deep search student contact fields
        if ($this->student) {
            return $this->student->father_phone
                ?? $this->student->guardian_phone
                ?? $this->student->mother_phone
                ?? $this->student->student_phone;
        }

        // 4. Fallback to generic phone logic if applicable (future usage)
        return null;
    }

    /**
     * Send the password reset notification.
     *
     * @param  string  $token
     * @return void
     */
    public function sendPasswordResetNotification($token)
    {
        $this->notify(new \App\Notifications\Auth\BrandedResetPassword($token));
    }

    /**
     * Determine if the user has verified their email address.
     * Overridden to honor global settings and exempt non-school-admin users.
     *
     * @return bool
     */
    public function hasVerifiedEmail()
    {
        // 1. Check if Email Verification is globally enabled
        // BUG FIX: Reduced from 3600 (1 hour) to 60s so admin toggle changes apply quickly
        $enableEmailVer = \Illuminate\Support\Facades\Cache::remember('reg_enable_email_verification', 60, function () {
            return \App\Models\Setting::where('key', 'reg_enable_email_verification')->value('value') ?? '1';
        });

        if ($enableEmailVer == '0') {
            return true; // Verification is disabled
        }

        // 2. Exempt all users except School Admins and Superadmins from email verification checks
        // (Teachers, Students, Parents are usually managed internally by the school)
        if (!in_array($this->user_type, ['school_admin', 'superadmin'])) {
            return true;
        }

        return ! is_null($this->email_verified_at);
    }

    // =========================================================================
    // ADMINLTE USER MENU INTEGRATION
    // =========================================================================

    /**
     * Get the user's avatar image URL for AdminLTE's topbar user menu.
     * Returns staff photo if available, otherwise a role-colored SVG avatar.
     */
    public function adminlte_image(): string
    {
        // Check for staff profile photo
        if ($this->staff && $this->staff->photo) {
            return \App\Support\Media::url($this->staff->photo);
        }

        // Generate SVG avatar with role-specific colors
        $initials = $this->getInitials();
        $colors = $this->getRoleColors();

        return $this->generateSvgAvatar($initials, $colors[0], $colors[1]);
    }

    /**
     * Get the user's role description for AdminLTE's topbar user menu.
     */
    public function adminlte_desc(): string
    {
        if ($this->user_type === 'superadmin') {
            return 'Super Admin';
        }

        $role = $this->roles->first();
        if ($role) {
            return str($role->name)->replace('_', ' ')->title()->toString();
        }

        return str($this->user_type)->replace('_', ' ')->title()->toString();
    }

    /**
     * Get the profile page URL based on user type.
     * Each role has a different profile page with different content.
     */
    public function getProfileUrl(): string
    {
        return match ($this->user_type) {
            'superadmin' => route('superadmin.profile.edit'),
            'parent', 'student' => route('parent.profile.edit'),
            default => $this->staff
                ? route('school.my-profile')
                : route('school.my-settings.edit'),
        };
    }

    /**
     * Get the password change page URL based on user type.
     * For superadmin and parent/student, password is on the same profile page.
     * For school staff roles, it's a separate dedicated page.
     */
    public function getPasswordUrl(): string
    {
        return match ($this->user_type) {
            'superadmin' => route('superadmin.profile.edit'),
            'parent', 'student' => route('parent.profile.edit'),
            default => route('school.my-settings.edit'),
        };
    }

    /**
     * Check if profile and password pages are different URLs.
     * Used to decide whether to show a separate "Change Password" link in the dropdown.
     */
    public function hasSeperatePasswordPage(): bool
    {
        return $this->getProfileUrl() !== $this->getPasswordUrl();
    }

    /**
     * Extract user initials from name (max 2 characters).
     */
    private function getInitials(): string
    {
        $words = preg_split('/\s+/', trim($this->name));
        if (count($words) >= 2) {
            return strtoupper(mb_substr($words[0], 0, 1) . mb_substr($words[array_key_last($words)], 0, 1));
        }

        return strtoupper(mb_substr($this->name, 0, 2));
    }

    /**
     * Get gradient color pair for the user's role.
     *
     * @return array{0: string, 1: string}
     */
    private function getRoleColors(): array
    {
        $roleName = $this->roles->first()?->name ?? $this->user_type;

        return match ($roleName) {
            'school_admin' => ['#f37021', '#ff9a56'],
            'teacher' => ['#4e73df', '#6f8ff8'],
            'accountant' => ['#1cc88a', '#36e0a0'],
            'librarian' => ['#8b5cf6', '#a78bfa'],
            'receptionist' => ['#e74a9a', '#f472b6'],
            'superadmin' => ['#e74c3c', '#ff6b6b'],
            'parent' => ['#f59e0b', '#fbbf24'],
            'student' => ['#06b6d4', '#22d3ee'],
            default => ['#6c757d', '#adb5bd'],
        };
    }

    /**
     * Generate an inline SVG avatar as a base64 data URI.
     * Creates a circular gradient background with centered white initials.
     */
    private function generateSvgAvatar(string $initials, string $color1, string $color2): string
    {
        $id = 'g' . crc32($color1 . $color2);
        $svg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 128 128" width="128" height="128">'
            . '<defs><linearGradient id="' . $id . '" x1="0%" y1="0%" x2="100%" y2="100%">'
            . '<stop offset="0%" style="stop-color:' . $color1 . '"/>'
            . '<stop offset="100%" style="stop-color:' . $color2 . '"/>'
            . '</linearGradient></defs>'
            . '<circle cx="64" cy="64" r="64" fill="url(#' . $id . ')"/>'
            . '<text x="64" y="64" text-anchor="middle" dominant-baseline="central" '
            . 'font-family="Inter,Segoe UI,sans-serif" font-size="48" font-weight="600" fill="#ffffff">'
            . htmlspecialchars($initials) . '</text></svg>';

        return 'data:image/svg+xml;base64,' . base64_encode($svg);
    }
}
