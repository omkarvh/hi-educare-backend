<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Per-school prepaid Communication Wallet. The `balance` is a cache of the latest
 * balance_after in comms_credit_transactions (the ledger is the source of truth).
 *
 * @see \App\Services\Comms\CommsWalletService
 */
class CommsWallet extends Model
{
    protected $table = 'school_comms_wallets';

    protected $fillable = [
        'school_id',
        'balance',
        'low_balance_threshold',
        'auto_block',
        'use_platform_whatsapp',
        'use_platform_sms',
        'currency',
    ];

    protected $casts = [
        'balance'                => 'decimal:2',
        'low_balance_threshold'  => 'decimal:2',
        'auto_block'             => 'boolean',
        'use_platform_whatsapp'  => 'boolean',
        'use_platform_sms'       => 'boolean',
    ];

    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(CommsCreditTransaction::class, 'school_id', 'school_id');
    }

    /**
     * Whether this wallet is opted in to the platform gateway for the given channel.
     */
    public function usesPlatform(string $channel): bool
    {
        return match ($channel) {
            'whatsapp' => (bool) $this->use_platform_whatsapp,
            'sms'      => (bool) $this->use_platform_sms,
            default    => false,
        };
    }

    public function isLow(): bool
    {
        return (float) $this->balance <= (float) $this->low_balance_threshold;
    }
}
