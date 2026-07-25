<?php

namespace App\Models;

use App\Traits\BelongsToSchool;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class LedgerAccount extends Model
{
    use HasFactory, BelongsToSchool;

    protected $fillable = [
        'school_id',
        'account_group_id',
        'name',
        'code',
        'nature',
        'is_system',
        'is_bank_account',
        'school_bank_account_id',
        'opening_balance',
        'current_balance',
    ];

    protected $casts = [
        'is_system'       => 'boolean',
        'is_bank_account' => 'boolean',
        'opening_balance' => 'decimal:2',
        'current_balance' => 'decimal:2',
    ];

    public function accountGroup()
    {
        return $this->belongsTo(AccountGroup::class);
    }

    public function schoolBankAccount()
    {
        return $this->belongsTo(SchoolBankAccount::class);
    }

    public function lines()
    {
        return $this->hasMany(JournalEntryLine::class);
    }

    /** True when this account's balance grows on the debit side (assets, expenses). */
    public function isDebitNature(): bool
    {
        return in_array($this->nature, AccountGroup::DEBIT_NATURES, true);
    }

    /**
     * Signed effect of a (debit, credit) pair on this account's natural balance.
     * Debit-nature accounts increase with debits; credit-nature with credits.
     */
    public function balanceDelta(float $debit, float $credit): float
    {
        return $this->isDebitNature()
            ? $debit - $credit
            : $credit - $debit;
    }
}
