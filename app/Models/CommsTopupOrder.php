<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A school's wallet top-up order. Mirrors SubscriptionOrder; flows through the same
 * platform payment gateways. Marked `paid` by CommsTopupService on confirmed
 * payment, which then credits the wallet.
 */
class CommsTopupOrder extends Model
{
    public const STATUS_PENDING              = 'pending';
    public const STATUS_PAID                 = 'paid';
    public const STATUS_FAILED               = 'failed';
    public const STATUS_PENDING_VERIFICATION = 'pending_verification';

    protected $guarded = [];

    protected $casts = [
        'payload'     => 'array',
        'credited_at' => 'datetime',
        'amount'      => 'decimal:2',
    ];

    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }
}
