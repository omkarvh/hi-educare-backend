<?php

namespace App\Models;

use App\Traits\BelongsToSchool;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class FeeType extends Model
{
    use HasFactory, BelongsToSchool;

    protected $fillable = [
        // Assignable for the same reason as on FeeGroup: firstOrCreate() in the
        // opening-due-balance path passes school_id, and outside a web request
        // there is no authenticated user for BelongsToSchool to fall back on.
        'school_id',
        'name',
        'fee_code',
        'description',
        'ledger_account_id',
    ];

    public function feeGroups()
    {
        return $this->belongsToMany(FeeGroup::class, 'fee_group_fee_type')
                    ->withPivot('amount', 'due_date', 'fine_type', 'fine_amount'); // Add new fields
    }

    public function ledgerAccount()
    {
        return $this->belongsTo(LedgerAccount::class);
    }
}