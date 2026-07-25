<?php

namespace App\Models;

use App\Traits\BelongsToSchool; // Assuming you have this for SaaS scope
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class IncomeHead extends Model
{
    use HasFactory, BelongsToSchool;

    protected $fillable = ['school_id', 'name', 'description', 'ledger_account_id'];

    public function incomes()
    {
        return $this->hasMany(Income::class);
    }

    public function ledgerAccount()
    {
        return $this->belongsTo(LedgerAccount::class);
    }
}