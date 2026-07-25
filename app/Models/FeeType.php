<?php

namespace App\Models;

use App\Traits\BelongsToSchool;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class FeeType extends Model
{
    use HasFactory, BelongsToSchool;

    protected $fillable = [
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