<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Immutable ledger entry for a Communication Wallet movement. One row per
 * top-up credit, per-message debit, refund, or manual adjustment.
 *
 * @see \App\Services\Comms\CommsWalletService
 */
class CommsCreditTransaction extends Model
{
    public const TYPE_CREDIT     = 'credit';
    public const TYPE_DEBIT      = 'debit';
    public const TYPE_REFUND     = 'refund';
    public const TYPE_ADJUSTMENT = 'adjustment';

    public const REF_TOPUP_ORDER       = 'topup_order';
    public const REF_DELIVERABILITY    = 'deliverability_log';
    public const REF_MANUAL            = 'manual';

    protected $fillable = [
        'school_id',
        'type',
        'channel',
        'category',
        'country',
        'amount',
        'balance_after',
        'reference_type',
        'reference_id',
        'notes',
        'created_by',
    ];

    protected $casts = [
        'amount'        => 'decimal:2',
        'balance_after' => 'decimal:2',
    ];

    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
