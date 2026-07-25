<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class NotificationDeliverabilityLog extends Model
{
    protected $fillable = [
        'school_id',
        'notifiable_type',
        'notifiable_id',
        'recipient_email',
        'status',
        'reason',
        'provider_message_id',
        'delivered_at',
        'notification_class',
        'channel',
        'subject',
        'message_content',
    ];

    protected $casts = [
        'delivered_at' => 'datetime',
    ];

    public function school()
    {
        return $this->belongsTo(School::class);
    }

    public function notifiable()
    {
        return $this->morphTo();
    }
}
