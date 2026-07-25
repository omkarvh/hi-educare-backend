<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SchoolBankAccount extends Model
{
    use HasFactory;

    protected $fillable = [
        'school_id',
        'account_name',
        'account_number',
        'bank_name',
        'ifsc_code',
        'branch_name',
        'account_type', // 'bank', 'cash'
        'opening_balance',
        'current_balance',
    ];

    public function school()
    {
        return $this->belongsTo(School::class);
    }

    public function feeDeposits()
    {
        return $this->hasMany(FeeDeposit::class, 'school_bank_account_id');
    }

    public function incomes()
    {
        return $this->hasMany(Income::class, 'school_bank_account_id');
    }

    public function expenses()
    {
        return $this->hasMany(Expense::class, 'school_bank_account_id');
    }

    // Helper to get formatted name
    public function getDisplayNameAttribute()
    {
        return $this->account_name . ($this->account_number ? " ({$this->account_number})" : "");
    }

    /**
     * Get an existing account or create a default one if none exists.
     */
    public static function getOrCreateDefault($schoolId, $type = 'cash')
    {
        $account = self::where('school_id', $schoolId)
            ->where('account_type', $type)
            ->first();

        if (!$account) {
            $account = self::create([
                'school_id' => $schoolId,
                'account_name' => $type === 'cash' ? 'Main Cash Account' : 'Main Bank Account',
                'account_type' => $type,
                'opening_balance' => 0,
                'current_balance' => 0,
            ]);
        }

        return $account;
    }
}
