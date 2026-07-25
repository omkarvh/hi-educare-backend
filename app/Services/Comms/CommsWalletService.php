<?php

namespace App\Services\Comms;

use App\Models\CommsCreditTransaction;
use App\Models\CommsRateCard;
use App\Models\CommsWallet;
use App\Models\School;
use App\Models\Setting;
use App\Notifications\Comms\CommsLowBalanceNotification;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * The single writer of the Communication Wallet ledger. Every balance movement —
 * top-up credit, per-message debit, refund-on-failure, manual adjustment — goes
 * through here inside a row-locked transaction so balances can never oversell or
 * race. The denormalised `balance` on school_comms_wallets is kept in step with
 * the latest `balance_after` written to comms_credit_transactions.
 *
 * @see docs/communication-wallet-plan.md
 */
class CommsWalletService
{
    /**
     * Fetch (or lazily create) the school's wallet. New wallets inherit the
     * platform currency.
     */
    public function getOrCreateWallet(School $school): CommsWallet
    {
        return CommsWallet::firstOrCreate(
            ['school_id' => $school->id],
            ['currency' => platform_currency_code()]
        );
    }

    /**
     * Resolve the rate for a (channel, category, destination country).
     *
     * Most-specific active row wins, cascading:
     *   1. (channel, category, country)
     *   2. (channel, any,      country)
     *   3. (channel, category, any)
     *   4. (channel, any,      any)
     *
     * `country` is the ISO code from DestinationResolver (null for local-format
     * numbers → default pricing, the pre-P3 behaviour). Returns null when the
     * channel is entirely unpriced — the caller must then treat the send as
     * "cannot charge" (skip + alert) rather than sending for free.
     */
    public function rateFor(string $channel, ?string $category, ?string $country = null): ?float
    {
        $combos = [];
        if ($country !== null) {
            if ($category !== null) {
                $combos[] = [$category, $country];
            }
            $combos[] = [null, $country];
        }
        if ($category !== null) {
            $combos[] = [$category, null];
        }
        $combos[] = [null, null];

        foreach ($combos as [$cat, $ctry]) {
            $rate = CommsRateCard::where('channel', $channel)
                ->when($cat === null, fn ($q) => $q->whereNull('category'), fn ($q) => $q->where('category', $cat))
                ->when($ctry === null, fn ($q) => $q->whereNull('country'), fn ($q) => $q->where('country', $ctry))
                ->where('is_active', true)
                ->value('rate');

            if ($rate !== null) {
                return (float) $rate;
            }
        }

        return null;
    }

    /**
     * Add money to the wallet (top-up, refund-style credit, or positive adjustment).
     */
    public function credit(
        School $school,
        float $amount,
        string $refType,
        $refId = null,
        ?int $createdBy = null,
        ?string $notes = null,
        string $type = CommsCreditTransaction::TYPE_CREDIT
    ): CommsCreditTransaction {
        return DB::transaction(function () use ($school, $amount, $refType, $refId, $createdBy, $notes, $type) {
            $wallet = $this->lockWallet($school);
            $wallet->balance = round((float) $wallet->balance + $amount, 2);
            $wallet->save();

            return $this->record($school, $type, null, null, $amount, (float) $wallet->balance, $refType, $refId, $createdBy, $notes);
        });
    }

    /**
     * Charge the wallet for one platform message.
     *
     * Atomic: row-locks the wallet, checks balance ≥ rate, debits, and writes the
     * ledger entry — all in one transaction so concurrent sends can't oversell.
     *
     * Idempotent: a debit tied to a notification_deliverability_logs row will not
     * charge twice on a queue re-run; the existing debit is returned instead.
     *
     * @return CommsCreditTransaction|null  the debit row on success (or the prior
     *         debit if already charged); null when the send cannot be charged
     *         (insufficient balance or unpriced channel) — caller skips + alerts.
     */
    public function debit(School $school, string $channel, ?string $category, string $refType, $refId, ?string $country = null): ?CommsCreditTransaction
    {
        return DB::transaction(function () use ($school, $channel, $category, $refType, $refId, $country) {
            // Idempotency guard — don't double-charge a re-queued notification.
            if ($refId !== null) {
                $existing = CommsCreditTransaction::where('reference_type', $refType)
                    ->where('reference_id', $refId)
                    ->where('type', CommsCreditTransaction::TYPE_DEBIT)
                    ->first();

                if ($existing) {
                    return $existing;
                }
            }

            $rate = $this->rateFor($channel, $category, $country);
            if ($rate === null) {
                return null; // unpriced channel — cannot charge
            }

            $wallet = $this->lockWallet($school);
            if ((float) $wallet->balance < $rate) {
                return null; // insufficient balance
            }

            // Auto-block: the school opted to stop platform sends once the
            // balance would fall below its low-balance threshold (a reserve
            // floor), instead of only when the wallet can't afford the rate.
            if ($wallet->auto_block
                && (float) $wallet->low_balance_threshold > 0
                && ((float) $wallet->balance - $rate) < (float) $wallet->low_balance_threshold) {
                return null; // reserve floor reached — treat as insufficient
            }

            $wallet->balance = round((float) $wallet->balance - $rate, 2);
            $wallet->save();

            return $this->record($school, CommsCreditTransaction::TYPE_DEBIT, $channel, $category, $rate, (float) $wallet->balance, $refType, $refId, null, null, $country);
        });
    }

    /**
     * Void a debit on confirmed hard failure / non-delivery (refund policy: refund
     * on any non-`sent` outcome). Idempotent on the originating reference so a
     * retry can't refund twice.
     */
    public function refund(School $school, CommsCreditTransaction $debit, ?string $notes = null): ?CommsCreditTransaction
    {
        return DB::transaction(function () use ($school, $debit, $notes) {
            if ($debit->reference_id !== null) {
                $already = CommsCreditTransaction::where('reference_type', $debit->reference_type)
                    ->where('reference_id', $debit->reference_id)
                    ->where('type', CommsCreditTransaction::TYPE_REFUND)
                    ->first();

                if ($already) {
                    return $already;
                }
            }

            $wallet = $this->lockWallet($school);
            $amount = (float) $debit->amount;
            $wallet->balance = round((float) $wallet->balance + $amount, 2);
            $wallet->save();

            return $this->record(
                $school,
                CommsCreditTransaction::TYPE_REFUND,
                $debit->channel,
                $debit->category,
                $amount,
                (float) $wallet->balance,
                $debit->reference_type,
                $debit->reference_id,
                null,
                $notes ?? "Refund of debit #{$debit->id}",
                $debit->country
            );
        });
    }

    /**
     * Manual superadmin adjustment (audited via created_by). Positive adds credit,
     * negative removes it (floored at zero).
     */
    public function adjust(School $school, float $signedAmount, int $createdBy, string $notes): CommsCreditTransaction
    {
        return DB::transaction(function () use ($school, $signedAmount, $createdBy, $notes) {
            $wallet = $this->lockWallet($school);
            $newBalance = round((float) $wallet->balance + $signedAmount, 2);
            $wallet->balance = max(0, $newBalance);
            $wallet->save();

            return $this->record(
                $school,
                CommsCreditTransaction::TYPE_ADJUSTMENT,
                null,
                null,
                abs($signedAmount),
                (float) $wallet->balance,
                CommsCreditTransaction::REF_MANUAL,
                null,
                $createdBy,
                $notes
            );
        });
    }

    /**
     * Email the school admin when the wallet is low (or a send was blocked),
     * throttled to once per 6 hours per school so it never spams during a batch.
     * Mail-only notification — never routes back through SMS/WhatsApp.
     */
    public function maybeAlertLowBalance(School $school, bool $blocked = false): void
    {
        $wallet = $school->commsWallet;
        if (!$wallet) {
            return;
        }
        if (!$blocked && !$wallet->isLow()) {
            return;
        }

        // Cache::add is atomic — first caller in the window wins, rest are no-ops.
        if (!Cache::add("comms_low_balance_alert_{$school->id}", 1, now()->addHours(6))) {
            return;
        }

        try {
            $school->notify(new CommsLowBalanceNotification($wallet, $blocked));
        } catch (\Throwable $e) {
            Log::warning('[Comms] low-balance alert failed: ' . $e->getMessage());
        }
    }

    /**
     * Whether the wallet could currently afford one message on
     * (channel, category, destination country) — mirrors debit()'s checks,
     * including the auto-block reserve floor.
     */
    public function canAfford(School $school, string $channel, ?string $category, ?string $country = null): bool
    {
        $rate = $this->rateFor($channel, $category, $country);
        if ($rate === null) {
            return false;
        }
        $wallet = $this->getOrCreateWallet($school);

        if ((float) $wallet->balance < $rate) {
            return false;
        }

        if ($wallet->auto_block
            && (float) $wallet->low_balance_threshold > 0
            && ((float) $wallet->balance - $rate) < (float) $wallet->low_balance_threshold) {
            return false;
        }

        return true;
    }

    /**
     * Row-lock the wallet for the duration of the surrounding transaction,
     * creating it first if the school has never had one.
     */
    private function lockWallet(School $school): CommsWallet
    {
        $wallet = CommsWallet::where('school_id', $school->id)->lockForUpdate()->first();
        if (!$wallet) {
            $this->getOrCreateWallet($school);
            $wallet = CommsWallet::where('school_id', $school->id)->lockForUpdate()->first();
        }

        return $wallet;
    }

    private function record(
        School $school,
        string $type,
        ?string $channel,
        ?string $category,
        float $amount,
        float $balanceAfter,
        string $refType,
        $refId,
        ?int $createdBy,
        ?string $notes,
        ?string $country = null
    ): CommsCreditTransaction {
        return CommsCreditTransaction::create([
            'school_id'      => $school->id,
            'type'           => $type,
            'channel'        => $channel,
            'category'       => $category,
            'country'        => $country,
            'amount'         => round($amount, 2),
            'balance_after'  => round($balanceAfter, 2),
            'reference_type' => $refType,
            'reference_id'   => $refId,
            'notes'          => $notes,
            'created_by'     => $createdBy,
        ]);
    }
}
