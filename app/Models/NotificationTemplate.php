<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * An editable notification template for a given (school|platform, type, channel,
 * language). See database/migrations/..._create_notification_templates_table.php
 * and docs/notification-templates-plan.md.
 */
class NotificationTemplate extends Model
{
    protected $guarded = [];

    protected $casts = [
        'meta_components' => 'array',
        'is_active'       => 'boolean',
    ];

    public const CHANNEL_EMAIL    = 'email';
    public const CHANNEL_SMS      = 'sms';
    public const CHANNEL_WHATSAPP = 'whatsapp';
    public const CHANNEL_PUSH     = 'push';

    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }

    public function type(): BelongsTo
    {
        return $this->belongsTo(NotificationType::class, 'notification_type_id');
    }

    public function isPlatformDefault(): bool
    {
        return $this->school_id === null;
    }
}
