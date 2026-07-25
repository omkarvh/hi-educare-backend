<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use OwenIt\Auditing\Contracts\Auditable;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;
use Illuminate\Notifications\Notifiable; // Added
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Support\Facades\Storage;

class School extends Model implements Auditable
{
    use HasFactory, Notifiable; // Added Notifiable
    use \OwenIt\Auditing\Auditable;

    /**
     * Attributes excluded from the audit trail — these hold credentials
     * (SMTP/WhatsApp/Meta/Telegram secrets, API key) that must not land in a
     * log readable from the school panel. Trade-off: changes to them won't
     * appear in the audit trail at all.
     *
     * @var list<string>
     */
    protected $auditExclude = [
        'mail_config',
        'sms_config',
        'whatsapp_config',
        'social_media_config',
        'telegram_bot_token',
        'api_key',
    ];

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'name',
        'slug', // <--- ADDED SLUG HERE
        'short_name',
        'email',
        'status',
        'plan_id',
        'subscription_ends_at',
        'logo',
        'phone',
        'address',
        'favicon',
        'branding',
        'signature',
        'school_code',
        'affiliated_by',
        'principal_name',
        'currency_symbol',
        'currency_code',
        'timezone',
        'attendance_method',
        'online_fee_payment_enabled',
        'fee_receipt_template_id',
        'mobile_fee_receipt_template_id',
        'country_code',
        'zk_device_ip',
        'zk_device_port',
        'zk_device_password',
        'sms_notifications_enabled',
        'mail_notifications_enabled',
        'sms_enabled',
        'sms_config',
        'otp_enabled',
        // Add whatsapp fields if not already migrated, but good to keep model clean
        'whatsapp_enabled',
        'whatsapp_config',
        'manual_whatsapp_enabled',
        'fcm_enabled',


        // ADD THESE LINES:
        'dashboard_style',
        'admission_fee_enabled',
        'admission_fee_amount',
        'admission_qr_code',
        'latitude',
        'longitude',
        'attendance_radius',
        'staff_attendance_geolocation_enabled',
        'staff_punch_in_start',
        'staff_punch_in_end',
        'staff_punch_out_start',
        'staff_punch_out_end',
        'api_key', // <--- Added API Key
        'disabled_modules',
        'restricted_modules',
        'timetable_max_periods_per_day',
        'timetable_max_consecutive_periods',
        'maintenance_mode',
        'custom_domain',
        'domain_status',
        'login_style',
        'custom_login_config',
        'mail_enabled',
        'mail_config',
        'daily_summary_enabled',
        'daily_summary_time',
        'daily_summary_channels',
        'backup_enabled',
        'backup_time',

        // Biometric Attendance Settings
        'biometric_punch_in_start',
        'biometric_punch_in_end',
        'biometric_punch_out_start',
        'biometric_punch_out_end',
        'school_start_time',
        'late_grace_minutes',
        'inventory_tax_name',
        'inventory_tax_id_name',

        // Telegram Bot Settings
        'telegram_enabled',
        'telegram_bot_token',
        'telegram_chat_id',

        // Onboarding
        'onboarding_completed_at',
        'onboarding_dismissed_at',

        // Fee Receipt Numbering
        'fee_receipt_config',
        'admission_no_config',
        'roll_number_config',

        // Social Media Autopost
        'social_media_config',

        // Library Settings
        'library_settings',

        // HR / Payroll Settings
        'weekly_off_days',
        'saturday_pattern',
    ];

    /**
     * The attributes that should be cast to native types.
     *
     * @var array
     */
    protected $casts = [
        'subscription_ends_at' => 'date',
        'sms_notifications_enabled' => 'boolean',
        'mail_notifications_enabled' => 'boolean',
        'sms_enabled' => 'boolean',
        'sms_config' => 'encrypted:array',
        'online_fee_payment_enabled' => 'boolean',
        'otp_enabled' => 'boolean',
        'whatsapp_enabled' => 'boolean',
        'manual_whatsapp_enabled' => 'boolean',
        'fcm_enabled' => 'boolean',
        'disabled_modules' => 'array',
        'restricted_modules' => 'array',
        'maintenance_mode' => 'boolean',
        'mail_enabled' => 'boolean',
        'mail_config' => 'array',
        'daily_summary_enabled' => 'boolean',
        'daily_summary_channels' => 'array',
        'backup_enabled' => 'boolean',
        'telegram_enabled' => 'boolean',
        'onboarding_completed_at' => 'datetime',
        'onboarding_dismissed_at' => 'datetime',
        'fee_receipt_config' => 'array',
        'admission_no_config' => 'array',
        'roll_number_config' => 'array',
        'social_media_config' => 'encrypted:array',
        'library_settings' => 'array',
        'weekly_off_days' => 'array',
        'branding' => 'array',
        'custom_login_config' => 'array',
    ];

    /**
     * Get the subscription plan for the school.
     */
    public function plan()
    {
        return $this->belongsTo(Plan::class);
    }

    /**
     * The school's own SMS gateway choice, normalized to
     * ['provider' => name, 'credentials' => array] — or null when nothing
     * usable is configured (unknown provider / required fields missing).
     *
     * Handles both config shapes:
     *  - new:    {provider: 'Twilio', credentials: {...}}   (any registered gateway)
     *  - legacy: {api_url: ..., http_method: ...}           (implicit Custom)
     */
    public function smsProviderConfig(): ?array
    {
        $config = $this->sms_config;
        if (!is_array($config)) {
            return null;
        }

        if (!empty($config['provider'])) {
            $provider = (string) $config['provider'];
            $credentials = is_array($config['credentials'] ?? null) ? $config['credentials'] : [];
        } else {
            // Legacy shape: the whole config array IS the Custom credentials.
            // Very old rows may lack http_method — CustomGateway defaults to GET,
            // so fill it rather than failing the required-field check below.
            $provider = 'Custom';
            $credentials = $config + ['http_method' => 'GET'];
        }

        $schema = \App\Services\SmsGateways\SmsGatewayRegistry::schemaFor($provider);
        if (!$schema) {
            return null;
        }

        foreach ($schema['fields'] as $field) {
            if (!empty($field['required']) && (($credentials[$field['key']] ?? '') === '')) {
                return null; // incomplete — treat as unconfigured
            }
        }

        return ['provider' => $provider, 'credentials' => $credentials];
    }

    /**
     * Whether the school has its own working SMS gateway configured
     * (enabled by the school admin AND a complete provider config saved).
     */
    public function hasOwnSmsGateway(): bool
    {
        return $this->sms_enabled && $this->smsProviderConfig() !== null;
    }

    /**
     * The school's own free-text WhatsApp provider, normalized to
     * ['provider' => name, 'credentials' => array] — or null when nothing
     * usable is configured. Template creds (whatsapp_config.meta /
     * threesixty_*) are separate: templates route by the TEMPLATE's provider.
     *
     * Shapes handled:
     *  - new:    {provider: 'UltraMsg', credentials: {...}, meta: {...}, ...}
     *  - legacy: {api_key: ..., sender: ..., api_url?, footer?}  (implicit SendWapi)
     */
    public function whatsAppProviderConfig(): ?array
    {
        $config = json_decode((string) $this->whatsapp_config, true) ?: [];
        if (!is_array($config) || $config === []) {
            return null;
        }

        if (!empty($config['provider'])) {
            $provider = (string) $config['provider'];
            $credentials = is_array($config['credentials'] ?? null) ? $config['credentials'] : [];
        } else {
            // Legacy shape: flat SendWAPI-style keys. Same gating as the old
            // channel check — api_key AND sender must both be present.
            if (empty($config['api_key']) || empty($config['sender'])) {
                return null;
            }
            $provider = 'SendWapi';
            $credentials = [
                'api_url' => !empty($config['api_url']) ? $config['api_url'] : 'https://wa.multischoolerp.com/send-message',
                'api_key' => $config['api_key'],
                'sender'  => $config['sender'],
                'footer'  => $config['footer'] ?? '',
            ];
        }

        $schema = \App\Services\WhatsAppGateways\WhatsAppGatewayRegistry::schemaFor($provider);
        if (!$schema) {
            return null;
        }

        foreach ($schema['fields'] as $field) {
            if (!empty($field['required']) && (($credentials[$field['key']] ?? '') === '')) {
                return null;
            }
        }

        return ['provider' => $provider, 'credentials' => $credentials];
    }

    /**
     * Whether the school has its own working free-text WhatsApp gateway.
     */
    public function hasOwnWhatsAppGateway(): bool
    {
        return $this->whatsapp_enabled && $this->whatsAppProviderConfig() !== null;
    }

    /**
     * Whether SMS notifications can be sent for this school at all.
     *
     * The superadmin flag (sms_notifications_enabled) gates the PLATFORM
     * gateway only; a school's own Custom SMS gateway costs the platform
     * nothing, so it unlocks SMS regardless of that flag. SmsChannel still
     * refuses the platform fallback when the flag is off.
     */
    public function canSendSms(): bool
    {
        return $this->sms_notifications_enabled || $this->hasOwnSmsGateway();
    }

    /**
     * Whether the school has its own working SMTP configured (enabled by the
     * school admin AND the essential connection fields saved).
     */
    public function hasOwnMailer(): bool
    {
        if (!$this->mail_enabled) {
            return false;
        }

        $config = $this->mail_config;

        return is_array($config)
            && !empty($config['host'])
            && !empty($config['username'])
            && !empty($config['password']);
    }

    /**
     * Whether NOTIFICATION email can be sent for this school.
     *
     * Mirrors canSendSms(): the superadmin flag (mail_notifications_enabled)
     * gates the PLATFORM SMTP only; a school's own SMTP costs the platform
     * nothing and unlocks email regardless. Auth-critical mail (password
     * reset, OTP, login credentials) never goes through this check.
     */
    public function canSendEmail(): bool
    {
        return $this->mail_notifications_enabled || $this->hasOwnMailer();
    }

    /**
     * Determine whether a feature module is enabled for this school.
     *
     * Centralizes the rule duplicated in BuildMenuListener and CheckModuleAccess:
     *   - Core modules (config modules.$key.is_core) are always enabled.
     *   - Otherwise the module must be in the plan's features AND not restricted
     *     (by superadmin) AND not disabled (by the school admin).
     *
     * @param  string  $key  Module key from config/modules.php
     */
    public function isModuleEnabled(string $key): bool
    {
        $isCore = config("modules.{$key}.is_core", false);
        if ($isCore) {
            return true;
        }

        $planFeatures = is_array($this->plan?->features) ? $this->plan->features : [];
        if (!in_array($key, $planFeatures, true)) {
            return false;
        }

        $restricted = is_array($this->restricted_modules) ? $this->restricted_modules : [];
        if (in_array($key, $restricted, true)) {
            return false;
        }

        $disabled = is_array($this->disabled_modules) ? $this->disabled_modules : [];
        if (in_array($key, $disabled, true)) {
            return false;
        }

        return true;
    }

    /**
     * Get all the users associated with this school.
     */
    public function users()
    {
        return $this->hasMany(User::class);
    }

    /**
     * The gateways that belong to the School.
     */
    public function gateways()
    {
        return $this->belongsToMany(Gateway::class, 'school_gateway')
            // Tell the relationship to use our new custom pivot model.
            ->using(SchoolGateway::class)
            // THIS IS THE CORRECTED LINE: We must specify all pivot columns here.
            ->withPivot('credentials', 'is_active', 'charge_type', 'charge_amount');
    }
    /**
     * Get all of the students for the school.
     */
    public function students()
    {
        return $this->hasMany(Student::class);
    }

    /**
     * Get all of the staff for the school.
     */
    public function staff()
    {
        return $this->hasMany(Staff::class);
    }

    /**
     * Get the academic sessions for the school.
     */
    public function academicSessions()
    {
        return $this->hasMany(AcademicSession::class);
    }

    /**
     * Get the classes for the school.
     */
    public function schoolClasses()
    {
        return $this->hasMany(SchoolClass::class);
    }

    /**
     * Get the subjects for the school.
     */
    public function subjects()
    {
        return $this->hasMany(Subject::class);
    }

    /**
     * Grading bands (A1, B2, …) used to turn marks into grades.
     */
    public function grades()
    {
        return $this->hasMany(Grade::class);
    }

    /**
     * Fee heads (Tuition, Transport, …) that fee structures are built from.
     */
    public function feeTypes()
    {
        return $this->hasMany(FeeType::class);
    }

    /**
     * Get the student fees records for the school.
     */
    public function studentFees()
    {
        return $this->hasMany(StudentFee::class);
    }
    /**
     * Get all of the expenses for the school.
     */
    public function expenses()
    {
        return $this->hasMany(Expense::class);
    }
    /**
     * =========================================================================
     * THE FIX: Add the missing notificationSettings relationship.
     * =========================================================================
     *
     * Get the notification settings configured by this school.
     */
    public function notificationSettings(): HasMany
    {
        return $this->hasMany(SchoolNotificationSetting::class);
    }

    /**
     * Get all FCM device tokens registered for this school.
     */
    public function fcmDeviceTokens(): HasMany
    {
        return $this->hasMany(FcmDeviceToken::class);
    }

    /**
     * =========================================================================
     * NEW: Specifies the email address for notifications sent to the school.
     * =========================================================================
     */
    public function routeNotificationForMail($notification)
    {
        // Use the school's primary email address.
        return $this->email;
    }

    /**
     * Route notifications for the Telegram channel.
     *
     * @return array{token: string, chat_id: string}|null
     */
    public function routeNotificationForTelegram(mixed $notification = null): ?array
    {
        if (!$this->telegram_enabled || empty($this->telegram_bot_token) || empty($this->telegram_chat_id)) {
            return null;
        }

        return [
            'token'   => $this->telegram_bot_token,
            'chat_id' => $this->telegram_chat_id,
        ];
    }

    /**
     * ✅ ADDED: Defines the relationship to the school's income records.
     */
    public function incomes(): HasMany
    {
        return $this->hasMany(Income::class);
    }


    public function getLogoUrlAttribute()
    {
        return $this->logo ? \App\Support\Media::url($this->logo) : null;
    }

    /**
     * Get all of the questions in the question bank for the school.
     */
    public function questionBanks(): HasMany // <-- ADD THIS NEW RELATIONSHIP
    {
        return $this->hasMany(QuestionBank::class);
    }

    /**
     * Get the student attendance records for the school.
     */
    public function studentAttendance()
    {
        return $this->hasMany(StudentAttendance::class);
    }

    /**
     * Get all subscriptions for the school (historical tracking).
     */
    public function subscriptions(): HasMany
    {
        return $this->hasMany(Subscription::class);
    }

    /**
     * Get the current active subscription.
     */
    public function activeSubscription()
    {
        return $this->hasOne(Subscription::class)->where('status', 'active')->latestOfMany();
    }

    /**
     * The school's prepaid Communication Wallet (platform WhatsApp/SMS sending).
     */
    public function commsWallet(): HasOne
    {
        return $this->hasOne(CommsWallet::class);
    }

    /**
     * Get the effective academic session for the school.
     *
     * Delegates to AcademicYearService, which honors an AcademicContext pin
     * (validated against this school) first, then `is_current`, then the
     * date-range match, then the most recent session. With no pin set this
     * resolves exactly like the old inline `is_current` lookup.
     */
    public function currentSession()
    {
        return app(\App\Services\Academic\AcademicYearService::class)->currentOrNull($this->id);
    }

    /**
     * Relationships for Global Engagement Audit
     */
    public function exams(): HasMany
    {
        return $this->hasMany(Exam::class);
    }

    public function homework(): HasMany
    {
        return $this->hasMany(Homework::class);
    }

    public function notices(): HasMany
    {
        return $this->hasMany(Notice::class);
    }

    public function events(): HasMany
    {
        return $this->hasMany(Event::class);
    }

    public function broadcastLogs(): HasMany
    {
        return $this->hasMany(BroadcastLog::class);
    }

    public function libraryIssues(): HasMany
    {
        return $this->hasMany(LibraryIssue::class);
    }

    public function inventoryItemIssues(): HasMany
    {
        return $this->hasMany(InventoryItemIssue::class);
    }

    /**
     * Get all gallery albums for the school.
     */
    public function galleryAlbums(): HasMany
    {
        return $this->hasMany(GalleryAlbum::class);
    }

    /**
     * Get the landing page configuration for the school.
     */
    public function landingConfig(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(SchoolLandingConfig::class);
    }

    /**
     * The "booted" method of the model.
     */
    protected static function booted()
    {
        static::addGlobalScope(new \App\Scopes\SchoolScope);
    }

    /**
     * Get the superadmins who manage this school (if scoped).
     */
    public function managers()
    {
        return $this->belongsToMany(User::class, 'managed_schools');
    }
}
